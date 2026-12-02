<?php

namespace App\Http\Controllers;

use App\Mail\ClientDisconnectedMail;
use App\Models\InstallationJob;
use App\Models\Technician;
use App\Models\TechnicianNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TechnicianDashboardController extends Controller
{
    /**
     * Require a fresh login before opening the technician's tasks from email links.
     */
    public function portalLogin(Request $request): \Illuminate\Http\RedirectResponse
    {
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        redirect()->setIntendedUrl(route('technician.tasks'));

        return redirect('/?login=1')->with('status', 'Please sign in with your technician account to open your tasks.');
    }

    private function resolveTechnician(): ?Technician
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $technician = $user->technicians()->first();
        if (!$technician && $user->email) {
            $technician = Technician::where('email', $user->email)->first();
            if ($technician && !$technician->user_id) {
                $technician->update(['user_id' => $user->id]);
            }
        }

        return $technician;
    }

    /**
     * Get technician data for views.
     */
    private function getTechnicianData()
    {
        $user = Auth::user();
        $technician = $this->resolveTechnician();
        $notifications = $technician
            ? TechnicianNotification::where('technician_id', $technician->id)->latest()->limit(10)->get()
            : collect();
        $unreadNotificationsCount = $technician
            ? TechnicianNotification::where('technician_id', $technician->id)->unread()->count()
            : 0;
        
        return [
            'user' => $user,
            'technician' => $technician,
            'techName' => $technician?->name ?? $user->name,
            'techEmail' => $technician?->email ?? $user->email,
            'initials' => $this->getInitials($technician?->name ?? $user->name),
            'notifications' => $notifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
        ];
    }
    
    /**
     * Get initials from name.
     */
    private function getInitials($name)
    {
        $parts = explode(' ', $name);
        $initials = '';
        foreach ($parts as $part) {
            if (strlen($initials) < 2) {
                $initials .= strtoupper(substr($part, 0, 1));
            }
        }
        return $initials ?: 'T';
    }
    
    /**
     * Get jobs stats.
     */
    private function getStats($technicianId)
    {
        return [
            'todayJobs' => InstallationJob::where('technician_id', $technicianId)
                ->whereDate('created_at', today())
                ->count(),
            'inProgressJobs' => InstallationJob::where('technician_id', $technicianId)
                ->whereIn('status', ['assigned', 'in_progress'])
                ->count(),
            'completedJobs' => InstallationJob::where('technician_id', $technicianId)
                ->where('status', 'completed')
                ->count(),
            'totalJobs' => InstallationJob::where('technician_id', $technicianId)->count(),
            'pendingJobs' => InstallationJob::where('technician_id', $technicianId)
                ->whereIn('status', ['pending', 'assigned', 'in_progress'])
                ->count(),
        ];
    }

    public function dashboard()
    {
        $techData = $this->getTechnicianData();
        $stats = $this->getStats($techData['technician']?->id);
        
        $tasks = InstallationJob::with('client')
            ->where('technician_id', $techData['technician']?->id)
            ->whereIn('status', ['pending', 'assigned', 'in_progress'])
            ->latest()
            ->limit(10)
            ->get();

        return view('technician.dashboard', compact('stats', 'tasks') + $techData);
    }
    
    /**
     * Display technician's tasks/jobs.
     */
    public function tasks(Request $request)
    {
        $techData = $this->getTechnicianData();
        $stats = $this->getStats($techData['technician']?->id);
        
        $status = $request->get('status', '');
        
        $tasks = InstallationJob::with('client')
            ->where('technician_id', $techData['technician']?->id)
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            }, function ($query) {
                $query->whereIn('status', ['pending', 'assigned', 'in_progress']);
            })
            ->latest()
            ->paginate(10);

        return view('technician.tasks', compact('tasks', 'stats', 'status') + $techData);
    }
    
/**
     * Display technician's job history.
     */
    public function history(Request $request)
    {
        $techData = $this->getTechnicianData();
        $stats = $this->getStats($techData['technician']?->id);
        
        $status = $request->get('status', 'completed');
        
        $history = InstallationJob::with('client')
            ->where('technician_id', $techData['technician']?->id)
            ->where('status', $status)
            ->latest()
            ->paginate(10);

        return view('technician.history', compact('history', 'stats', 'status') + $techData);
    }
    
    /**
     * Start a job (mark as in_progress).
     */
    public function startJob(InstallationJob $job): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $techData = $this->getTechnicianData();

        // Verify the job belongs to this technician
        if ($job->technician_id !== $techData['technician']?->id) {
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }

            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $job->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Job started! Good luck.');
    }
    
/**
     * Complete a job.
     */
    public function completeJob(Request $request, InstallationJob $job): \Illuminate\Http\RedirectResponse
    {
        $techData = $this->getTechnicianData();
        
        // Verify the job belongs to this technician
        if ($job->technician_id !== $techData['technician']?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }
        
        $request->validate([
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:5120'], // Max 5MB
        ]);
        
        $photoPath = null;
        
        // Handle photo upload
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $fileName = 'job-' . $job->id . '-' . time() . '.' . $photo->getClientOriginalExtension();
            $photoPath = $photo->storeAs('job-photos', $fileName, 'public');
        }
        
$job->update([
            'status' => 'completed',
            'completed_by' => $techData['user']->id,
            'completed_at' => now(),
            'completion_notes' => $request->input('completion_notes'),
            'photo' => $photoPath,
        ]);
        
        // Refresh to get updated photo value
        $job->refresh();
        
        // Handle disconnection vs activation jobs
        if ($job->job_type === 'disconnection') {
            $job->client->update(['status' => 'inactive']);
            $job->client->refresh();

            if ($job->client->email) {
                try {
                    \Mail::to(trim((string) $job->client->email))->send(new ClientDisconnectedMail($job->client, $job));
                    \Log::info('Disconnection completion email sent to ' . $job->client->email);
                } catch (\Throwable $e) {
                    \Log::error('Failed to send disconnection completion email: ' . $e->getMessage());
                }
            }
        } else {
            if (in_array($job->job_type, ['new_installation', 'reconnection']) || $job->client->status === 'pending_installation') {
                $job->client->update(['status' => 'active']);
            }

            // Create initial billing now that installation is complete
            if (!$job->client->billings()->exists()) {
                app(ClientController::class)->createBillingForClient($job->client);
            }

            // Send full account info + portal credentials to client on completion
            $job->client->refresh();
            try {
                \Mail::to($job->client->email)->send(new \App\Mail\ClientJobCompletedMail($job->client, $job));
                \Log::info('Job completion email sent to ' . $job->client->email);
            } catch (\Exception $e) {
                \Log::error('Failed to send job completion email: ' . $e->getMessage());
            }
        }

        if ($job->technician && $job->technician->status === 'busy') {
            $job->technician->update(['status' => 'available']);
        }

        // Notify admins about job completion (with fresh job data including photo)
        \App\Models\AdminNotification::notifyJobCompleted($job);

        $successMessage = $job->job_type === 'disconnection'
            ? 'Disconnection job completed! Admin and client have been notified.'
            : 'Job completed! Great work.';

        return redirect()->back()->with('success', $successMessage);
    }

    public function recentNotifications(): \Illuminate\Http\JsonResponse
    {
        $technician = $this->resolveTechnician();
        if (!$technician) {
            return response()->json([
                'unread_count' => 0,
                'notifications' => [],
            ]);
        }

        $notifications = TechnicianNotification::where('technician_id', $technician->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(function (TechnicianNotification $n) {
                $ticketId = $n->data['ticket_id'] ?? null;
                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'is_read' => (bool) $n->is_read,
                    'created_human' => $n->created_at->diffForHumans(),
                    'url' => ($n->type === TechnicianNotification::TYPE_TICKET_ASSIGNED && $ticketId)
                        ? route('technician.tickets.show', $ticketId)
                        : route('technician.tasks'),
                    'read_url' => route('technician.notifications.read', $n->id),
                ];
            });

        $unreadCount = TechnicianNotification::where('technician_id', $technician->id)
            ->unread()
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markNotificationRead(TechnicianNotification $notification): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $technician = $this->resolveTechnician();
        if ($technician && $notification->technician_id === $technician->id) {
            $notification->markAsRead();
        }

        if (request()->expectsJson()) {
            $unreadCount = $technician
                ? TechnicianNotification::where('technician_id', $technician->id)->unread()->count()
                : 0;
            return response()->json(['success' => true, 'unread_count' => $unreadCount]);
        }

        return redirect()->back();
    }

    public function markAllNotificationsRead(): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $technician = $this->resolveTechnician();
        if ($technician) {
            TechnicianNotification::where('technician_id', $technician->id)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
        }

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'unread_count' => 0]);
        }

        return redirect()->back();
    }
}

