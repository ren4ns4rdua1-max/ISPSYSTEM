# TODO_CLIENT_APPROVAL_FEATURE.md

- [ ] Remove email verification gating from client approval flow.
  - [ ] In `app/Http/Controllers/ClientController.php` remove `$client->email_verified_at` checks blocking approvals.
  - [ ] In `approve()` and `approveAndAssign()` ensure status is set to `active` (and optionally `pending_installation` for assignment workflow) without requiring email verification.
- [ ] Update guest registration so newly created client accounts are automatically marked as email verified.
  - [ ] In `ClientController@storeGuest` set `email_verified_at = now()`.
  - [ ] In `ClientController@storeGuest` clear `email_verification_token` (set to `null`).
- [ ] After approval flow, ensure portal user/account becomes usable.
  - [ ] Confirm `createClientPortalUser()` is still called during admin approval.
- [ ] Add/confirm automated test for approval without email verification.
  - [ ] Feature test: create client with `status=pending_approval` and `email_verified_at=null` then POST approve route and assert status becomes `active` and portal user exists.
- [ ] Run tests.
  - [ ] `php artisan test`
