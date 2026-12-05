<?php

namespace App\Http\Controllers;

use App\Mail\ClientTicketResolvedMail;
use App\Models\AdminNotification;
use App\Models\SupportTicket;
use App\Models\Technician;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TechnicianSupportTicketController extends Controller
{
    private function technicianOrFail(): ?Technician
    {
        return Auth::user()->technicians()->first();
    }

    public function index(Request $request)
    {
        $technician = $this->technicianOrFail();
        $baseQuery = SupportTicket::where('technician_id', $technician?->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('status', 'open')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'resolved' => (clone $baseQuery)->where('status', 'resolved')->count(),
            'closed' => (clone $baseQuery)->where('status', 'closed')->count(),
        ];

        $query = SupportTicket::with('client')
            ->where('technician_id', $technician?->id);

        $status = $request->get('status');
        if ($status) {
            $query->where('status', $status);
        }

        $tickets = $query->latest()->paginate(10)->withQueryString();

        return view('technician.tickets.index', compact('tickets', 'status', 'technician', 'counts'));
    }

    public function show(SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $ticket->load(['client', 'technician']);

        return view('technician.tickets.show', compact('ticket', 'technician'));
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'troubleshooting_notes' => ['nullable', 'string', 'max:10000'],
            'proof_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $wasResolvedBefore = $ticket->status === 'resolved';
        $photoPath = $this->storeProofPhoto($request, $ticket);
        $hasNewPhoto = $request->hasFile('proof_photo');

        $ticket->update([
            'status' => $request->status,
            'technician_id' => $technician?->id,
            'troubleshooting_notes' => $request->filled('troubleshooting_notes') ? $request->troubleshooting_notes : $ticket->troubleshooting_notes,
            'proof_photo' => $photoPath ?? $ticket->proof_photo,
            'assigned_at' => $ticket->assigned_at ?? now(),
            'resolved_at' => $request->status === 'resolved' ? ($ticket->resolved_at ?? now()) : $ticket->resolved_at,
            'closed_at' => $request->status === 'closed' ? now() : $ticket->closed_at,
        ]);

        if ($request->status === 'resolved' && (!$wasResolvedBefore || $hasNewPhoto)) {
            $this->notifyTicketCompleted($ticket);
        }

        return redirect()->route('technician.tickets.show', $ticket)->with('success', 'Ticket updated.');
    }

    public function complete(Request $request, SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $request->validate([
            'solution' => ['required', 'string', 'max:10000'],
            'troubleshooting_notes' => ['nullable', 'string', 'max:10000'],
            'proof_photo' => ['required', 'image', 'max:5120'],
        ]);

        $photoPath = $this->storeProofPhoto($request, $ticket);

        $ticket->update([
            'status' => 'resolved',
            'technician_id' => $technician?->id,
            'troubleshooting_notes' => $request->filled('troubleshooting_notes') ? $request->troubleshooting_notes : $ticket->troubleshooting_notes,
            'solution' => $request->solution,
            'proof_photo' => $photoPath ?? $ticket->proof_photo,
            'assigned_at' => $ticket->assigned_at ?? now(),
            'resolved_at' => now(),
        ]);

        $this->notifyTicketCompleted($ticket);

        return redirect()->route('technician.tickets.show', $ticket)
            ->with('success', "Ticket #{$ticket->id} completed with proof photo! Admin and client have been notified.");
    }

    /**
     * Unified single-button ticket action: update status, troubleshooting notes, solution, proof photo, and client reply.
     */
    public function saveWork(Request $request, SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $isCompleting = $request->input('status') === 'resolved';

        $rules = [
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'troubleshooting_notes' => ['nullable', 'string', 'max:10000'],
            'solution' => [$isCompleting && empty($ticket->solution) ? 'required' : 'nullable', 'string', 'max:10000'],
            'admin_reply' => ['nullable', 'string', 'max:10000'],
            'proof_photo' => [$isCompleting && empty($ticket->proof_photo) ? 'required' : 'nullable', 'image', 'max:5120'],
        ];

        $request->validate($rules, [
            'solution.required' => 'Please enter the solution before marking the ticket Resolved.',
            'proof_photo.required' => 'Please upload a proof-of-completion photo before marking the ticket Resolved.',
        ]);

        $wasResolvedBefore = $ticket->status === 'resolved';
        $hasNewPhoto = $request->hasFile('proof_photo');
        $photoPath = $this->storeProofPhoto($request, $ticket);

        $updateData = [
            'status' => $request->status,
            'technician_id' => $technician?->id,
            'assigned_at' => $ticket->assigned_at ?? now(),
            'resolved_at' => $request->status === 'resolved' ? ($ticket->resolved_at ?? now()) : $ticket->resolved_at,
            'closed_at' => $request->status === 'closed' ? now() : $ticket->closed_at,
        ];

        if ($request->filled('troubleshooting_notes')) {
            $updateData['troubleshooting_notes'] = $request->troubleshooting_notes;
        }
        if ($request->filled('solution')) {
            $updateData['solution'] = $request->solution;
        }
        if ($photoPath) {
            $updateData['proof_photo'] = $photoPath;
        }
        if ($request->filled('admin_reply')) {
            $updateData['admin_reply'] = $request->admin_reply;
            $updateData['replied_at'] = now();
        }

        $ticket->update($updateData);

        if ($request->status === 'resolved' && (!$wasResolvedBefore || $hasNewPhoto)) {
            $this->notifyTicketCompleted($ticket);
        }

        $message = $request->status === 'resolved'
            ? "Ticket #{$ticket->id} completed! Admin and client have been notified with your proof photo."
            : "Ticket #{$ticket->id} updated (" . ucfirst(str_replace('_', ' ', $request->status)) . ").";

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('technician.tickets.index')->with('success', $message);
        }

        return redirect()->route('technician.tickets.show', $ticket)->with('success', $message);
    }

    public function addSolution(Request $request, SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $request->validate([
            'solution' => ['required', 'string', 'max:10000'],
            'solution_status' => ['nullable', 'in:resolved,in_progress,open'],
            'proof_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $wasResolvedBefore = $ticket->status === 'resolved';
        $nextStatus = $request->solution_status ?: $ticket->status;
        $photoPath = $this->storeProofPhoto($request, $ticket);
        $hasNewPhoto = $request->hasFile('proof_photo');

        $ticket->update([
            'solution' => $request->solution,
            'proof_photo' => $photoPath ?? $ticket->proof_photo,
            'status' => $nextStatus,
            'resolved_at' => $nextStatus === 'resolved' ? ($ticket->resolved_at ?? now()) : $ticket->resolved_at,
        ]);

        if ($nextStatus === 'resolved' && (!$wasResolvedBefore || $hasNewPhoto)) {
            $this->notifyTicketCompleted($ticket);
        }

        return redirect()->route('technician.tickets.show', $ticket)->with('success', 'Solution saved.');
    }

    private function storeProofPhoto(Request $request, SupportTicket $ticket): ?string
    {
        if (!$request->hasFile('proof_photo')) {
            return null;
        }

        $photo = $request->file('proof_photo');
        $fileName = 'ticket-' . $ticket->id . '-' . time() . '.' . $photo->getClientOriginalExtension();

        return $photo->storeAs('ticket-photos', $fileName, 'public');
    }

    private function notifyTicketCompleted(SupportTicket $ticket): void
    {
        $ticket->refresh();
        $ticket->load(['client', 'technician']);

        if ($ticket->client?->email) {
            try {
                Mail::to(trim((string) $ticket->client->email))
                    ->send(new ClientTicketResolvedMail($ticket->client, $ticket));
            } catch (\Throwable $e) {
                Log::error('Failed to send ticket resolved mail: ' . $e->getMessage());
            }
        }

        try {
            AdminNotification::notifyTicketResolved($ticket);
        } catch (\Throwable $e) {
            Log::error('Failed to notify admins for completed ticket: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $technician = $this->technicianOrFail();
        $clients = \App\Models\Client::orderBy('name')->get();

        return view('technician.tickets.create', compact('technician', 'clients'));
    }

    public function store(Request $request)
    {
        $technician = $this->technicianOrFail();

        $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'priority' => ['required', 'in:low,medium,high'],
        ]);

        $ticket = SupportTicket::create([
            'client_id' => $request->client_id,
            'technician_id' => $technician->id,
            'subject' => $request->subject,
            'message' => $request->message,
            'priority' => $request->priority,
            'status' => 'open',
            'assigned_at' => now(),
        ]);

        return redirect()->route('technician.tickets.show', $ticket)->with('success', 'Ticket created and assigned successfully.');
    }

    public function addReply(Request $request, SupportTicket $ticket)
    {
        $technician = $this->technicianOrFail();

        if ($ticket->technician_id !== $technician?->id) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $request->validate([
            'admin_reply' => ['required', 'string', 'max:10000'],
        ]);

        $ticket->update([
            'admin_reply' => $request->admin_reply,
            'replied_at' => now(),
        ]);

        return redirect()->route('technician.tickets.show', $ticket)->with('success', 'Reply sent to client.');
    }
}

