# Functional Test Cases

This document contains detailed functional test cases for the Chat Application. The tests verify expected behavior under valid and invalid input scenarios.

Target audience: Development team, QA engineers.
Application environment: Development and test environments.

---

## A. User Registration

### REG-001

Test ID: REG-001
Test objective: Verify that a new user can successfully register with valid data.
Prerequisites: No user is logged in. The application registration page is accessible. The email address used does not exist in the system.

Test steps:
1. Navigate to the registration page.
2. Enter a valid name in the name field (e.g., John Doe).
3. Enter a valid, unique email address in the email field (e.g., valid_email@example.com).
4. Enter a strong password in the password field (e.g., strong_password123!).
5. Enter the same password in the password confirmation field.
6. Click the register or submit button.

Expected result: The user account is created. A success message or redirect is displayed. A verification email is sent to the provided email address. The user can proceed to verify their email or is informed about the verification requirement.

Test type: Functional test.
Priority: High.

---

### REG-002

Test ID: REG-002
Test objective: Verify that registration fails when using an email address that already exists in the system.
Prerequisites: No user is logged in. A user account with the email existing_email@example.com already exists in the system.

Test steps:
1. Navigate to the registration page.
2. Enter a valid name in the name field (e.g., Jane Smith).
3. Enter the existing email address in the email field (e.g., existing_email@example.com).
4. Enter a strong password in the password field (e.g., strong_password123!).
5. Enter the same password in the password confirmation field.
6. Click the register or submit button.

Expected result: Registration fails. A validation error message is displayed indicating that the email has already been taken or is not unique. The user account is not created. The user remains on the registration page.

Test type: Functional test.
Priority: High.

---

### REG-003

Test ID: REG-003
Test objective: Verify that registration fails when using an invalid email format.
Prerequisites: No user is logged in.

Test steps:
1. Navigate to the registration page.
2. Enter a valid name in the name field (e.g., John Doe).
3. Enter an invalid email format in the email field (e.g., invalid-email, notanemail, or user@).
4. Enter a strong password in the password field (e.g., strong_password123!).
5. Enter the same password in the password confirmation field.
6. Click the register or submit button.

Expected result: Registration fails. A validation error message is displayed indicating that the email format is invalid. The user account is not created. The user remains on the registration page.

Test type: Functional test.
Priority: High.

---

### REG-004

Test ID: REG-004
Test objective: Verify that registration fails when the password and password confirmation do not match.
Prerequisites: No user is logged in.

Test steps:
1. Navigate to the registration page.
2. Enter a valid name in the name field (e.g., John Doe).
3. Enter a valid, unique email address in the email field (e.g., valid_email@example.com).
4. Enter a strong password in the password field (e.g., strong_password123!).
5. Enter a different value in the password confirmation field (e.g., different_password456!).
6. Click the register or submit button.

Expected result: Registration fails. A validation error message is displayed indicating that the password confirmation does not match. The user account is not created. The user remains on the registration page.

Test type: Functional test.
Priority: High.

---

### REG-005

Test ID: REG-005
Test objective: Verify that registration fails when the password does not meet the minimum strength requirements (minimum 8 characters, at least one number, at least one symbol).
Prerequisites: No user is logged in.

Test steps:
1. Navigate to the registration page.
2. Enter a valid name in the name field (e.g., John Doe).
3. Enter a valid, unique email address in the email field (e.g., valid_email@example.com).
4. Enter a weak password in the password field (e.g., short, weak, or password without numbers or symbols).
5. Enter the same weak password in the password confirmation field.
6. Click the register or submit button.

Expected result: Registration fails. A validation error message is displayed indicating that the password does not meet the requirements (e.g., minimum length, required numbers, required symbols). The user account is not created. The user remains on the registration page.

Test type: Functional test.
Priority: High.

---

### REG-006

Test ID: REG-006
Test objective: Verify that registration fails when required fields are left blank.
Prerequisites: No user is logged in.

Test steps:
1. Navigate to the registration page.
2. Leave the name field empty.
3. Leave the email field empty.
4. Leave the password field empty.
5. Leave the password confirmation field empty.
6. Click the register or submit button.

Expected result: Registration fails. Validation error messages are displayed for each required field that is blank (name, email, password). The user account is not created. The user remains on the registration page.

Test type: Functional test.
Priority: High.

---

## B. Forgotten Password Feature

### PWN-001

Test ID: PWN-001
Test objective: Verify that a user can successfully request a password reset link and complete the password reset process with a valid email address.
Prerequisites: A user account exists with a verified email address (e.g., valid_user@example.com). No user is logged in. The application has access to send emails (e.g., Mailpit in development).

Test steps:
1. Navigate to the forgot password page.
2. Enter the valid registered email address in the email field (e.g., valid_user@example.com).
3. Click the submit button to request a reset link.
4. Verify that a success message is displayed indicating that a reset link has been sent if the account exists.
5. Open the email inbox for the provided email address and locate the password reset email.
6. Click the password reset link in the email (which navigates to the reset password page with token and email parameters).
7. Enter a new strong password in the password field (e.g., new_strong_password456!).
8. Enter the same password in the password confirmation field.
9. Click the reset password button.

Expected result: The forgot password request returns a success message. The password reset email is received. After following the link and submitting the new password, a success message is displayed. The user can log in with the new password. The old password no longer works.

Test type: Functional test.
Priority: High.

---

### PWN-002

Test ID: PWN-002
Test objective: Verify that the forgot password endpoint returns the same success message for a non-existent email address to prevent email enumeration.
Prerequisites: No user is logged in. The email address does not exist in the system.

Test steps:
1. Navigate to the forgot password page.
2. Enter a non-existent email address in the email field (e.g., nonexistent@example.com).
3. Click the submit button to request a reset link.

Expected result: The system returns the same success message as for a valid email (e.g., If an account exists for that email, a password reset link has been sent.). No email is sent. No indication is given that the email does not exist. This prevents attackers from discovering valid email addresses.

Test type: Functional test.
Priority: High.

---

### PWN-003

Test ID: PWN-003
Test objective: Verify that the forgot password request fails when an invalid email format is provided.
Prerequisites: No user is logged in.

Test steps:
1. Navigate to the forgot password page.
2. Enter an invalid email format in the email field (e.g., invalid-format or missing@domain).
3. Click the submit button to request a reset link.

Expected result: The request fails with a validation error. An error message is displayed indicating that the email format is invalid. No email is sent. The user remains on the forgot password page.

Test type: Functional test.
Priority: High.

---

### PWN-004

Test ID: PWN-004
Test objective: Verify that password reset fails when using an expired or invalid password reset token.
Prerequisites: No user is logged in. The user has navigated to the reset password page (e.g., via a manually constructed URL or an expired link).

Test steps:
1. Navigate to the reset password page with an invalid or expired token in the URL (e.g., /reset-password?token=invalid_token&email=valid_user@example.com).
2. Enter a new strong password in the password field (e.g., new_strong_password456!).
3. Enter the same password in the password confirmation field.
4. Click the reset password button.

Expected result: The reset request fails. An error message is displayed indicating that the password reset token is invalid or has expired. The user's password is not changed. The user is informed to request a new reset link.

Test type: Functional test.
Priority: High.

---

### PWN-005

Test ID: PWN-005
Test objective: Verify that password reset succeeds when entering a valid new password with matching confirmation.
Prerequisites: The user has a valid, non-expired password reset token (obtained from the reset email). The user is on the reset password page with the token and email pre-filled or available.

Test steps:
1. Navigate to the reset password page using the valid link from the password reset email.
2. Verify that the email field is pre-filled and read-only.
3. Enter a new strong password in the password field (e.g., new_strong_password456!).
4. Enter the same password in the password confirmation field.
5. Click the reset password button.

Expected result: The password is successfully reset. A success message is displayed. The user is redirected or provided a link to the login page. The user can log in with the new password.

Test type: Functional test.
Priority: High.

---

### PWN-006

Test ID: PWN-006
Test objective: Verify that password reset fails when the new password does not meet strength requirements or when password and confirmation do not match.
Prerequisites: The user has a valid, non-expired password reset token. The user is on the reset password page.

Test steps:
1. Navigate to the reset password page using the valid link from the password reset email.
2. Enter a weak or invalid password (e.g., short, or without numbers/symbols) in the password field.
3. Enter the same weak password in the password confirmation field.
4. Click the reset password button.

Expected result: The reset request fails. A validation error message is displayed indicating that the password does not meet the requirements. The user's password is not changed. The user remains on the reset password page.

Test type: Functional test.
Priority: High.

---

### PWN-007

Test ID: PWN-007
Test objective: Verify that password reset fails when the password and password confirmation do not match during the reset process.
Prerequisites: The user has a valid, non-expired password reset token. The user is on the reset password page.

Test steps:
1. Navigate to the reset password page using the valid link from the password reset email.
2. Enter a new strong password in the password field (e.g., new_strong_password456!).
3. Enter a different value in the password confirmation field (e.g., different_password789!).
4. Click the reset password button.

Expected result: The reset request fails. A validation error message is displayed indicating that the password confirmation does not match. The user's password is not changed. The user remains on the reset password page.

Test type: Functional test.
Priority: High.

---

## C. Mark as Friend Feature

The Mark as Friend feature is implemented as a friend request flow. A user sends a friend request to another user. When the recipient accepts the request, a friendship is created. The following test cases cover sending friend requests, accepting them, and removing friendships.

### FRD-001

Test ID: FRD-001
Test objective: Verify that a user can successfully add another user as a friend by sending a friend request and having it accepted.
Prerequisites: User A is logged in with a verified email. User B exists in the system with a verified email. User A and User B are not already friends. No pending friend request exists between them.

Test steps:
1. User A logs in and navigates to the user list or friends section.
2. User A locates User B in the list and clicks the button to send a friend request (e.g., Send Friend Request).
3. User B logs in and navigates to the friend requests or friends management section.
4. User B sees the pending friend request from User A.
5. User B clicks the accept button for the friend request from User A.
6. User A and User B verify that they appear in each other's friends list.

Expected result: The friend request is created and appears in User B's received requests. After User B accepts, the friendship is created. Both users see each other in their friends list. The pending request is removed from User B's list. A success indication is displayed.

Test type: Functional test.
Priority: High.

---

### FRD-002

Test ID: FRD-002
Test objective: Verify that a user cannot send a friend request to themselves.
Prerequisites: User A is logged in with a verified email.

Test steps:
1. User A logs in and navigates to the user list or the interface where friend requests can be sent.
2. User A attempts to send a friend request using their own user ID as the recipient (e.g., by calling the API with recipient_id equal to User A's ID, or by any UI that would allow this).

Expected result: The request fails. An error message is displayed indicating that the user cannot send a friend request to themselves (e.g., You cannot send a friend request to yourself.). No friend request is created. The user receives an appropriate error response (e.g., 422 status).

Test type: Functional test.
Priority: High.

---

### FRD-003

Test ID: FRD-003
Test objective: Verify that a user cannot send a friend request to someone who is already a friend.
Prerequisites: User A and User B are logged in and are already friends.

Test steps:
1. User A logs in and navigates to the user list.
2. User A attempts to send a friend request to User B (e.g., by clicking Send Friend Request on User B's profile if the option is still visible, or by calling the API with User B's ID as recipient_id).

Expected result: The request fails. An error message is displayed indicating that the user is already friends with this user (e.g., You are already friends with this user.). No new friend request is created. The user receives an appropriate error response (e.g., 409 status).

Test type: Functional test.
Priority: High.

---

### FRD-004

Test ID: FRD-004
Test objective: Verify that a user cannot send a friend request to a non-existent user ID.
Prerequisites: User A is logged in with a verified email.

Test steps:
1. User A logs in.
2. User A attempts to send a friend request with a recipient_id that does not exist in the system (e.g., a very high number or a deleted user's ID). This may be done via API or by manipulating the UI if such an option exists.

Expected result: The request fails. A validation error is returned indicating that the selected user does not exist (e.g., The selected recipient is invalid. or similar validation message for the recipient_id field). No friend request is created. The user receives an appropriate error response (e.g., 422 status).

Test type: Functional test.
Priority: High.

---

### FRD-005

Test ID: FRD-005
Test objective: Verify that a user cannot send a friend request when a pending request already exists between the two users.
Prerequisites: User A has already sent a friend request to User B. User B has not yet accepted or declined. User A is logged in.

Test steps:
1. User A logs in and navigates to the user list.
2. User A attempts to send another friend request to User B.

Expected result: The request fails. An error message is displayed indicating that a pending friend request already exists between the users (e.g., A pending friend request already exists between you and this user.). No duplicate friend request is created. The user receives an appropriate error response (e.g., 409 status).

Test type: Functional test.
Priority: Medium.

---

### FRD-006

Test ID: FRD-006
Test objective: Verify that a user cannot send a friend request to an inactive user (user without verified email).
Prerequisites: User A is logged in with a verified email. User B exists in the system but has not verified their email (email_verified_at is null).

Test steps:
1. User A logs in and navigates to the user list.
2. User A attempts to send a friend request to User B (who appears in the list if unverified users are visible, or via API with User B's ID).

Expected result: The request fails. An error message is displayed indicating that the selected user is not active (e.g., The selected user is not active.). No friend request is created. The user receives an appropriate error response (e.g., 422 status).

Test type: Functional test.
Priority: Medium.

---

### FRD-007

Test ID: FRD-007
Test objective: Verify that a user can remove another user from their friends list (unmark as friend).
Prerequisites: User A and User B are logged in and are friends.

Test steps:
1. User A logs in and navigates to the friends list or friend management section.
2. User A locates User B in the friends list.
3. User A clicks the button to remove the friendship (e.g., Remove Friend or Unfriend).
4. User A confirms the action if a confirmation dialog is presented.
5. User A and User B verify the updated friends list.

Expected result: The friendship is removed. User B no longer appears in User A's friends list. User A no longer appears in User B's friends list. A success message or indication is displayed. Both users can send a new friend request to each other in the future if desired.

Test type: Functional test.
Priority: High.

---

### FRD-008

Test ID: FRD-008
Test objective: Verify that an unauthenticated user cannot send a friend request.
Prerequisites: No user is logged in.

Test steps:
1. Without logging in, attempt to call the friend request API endpoint (POST /api/v1/friend-requests) with a valid recipient_id, or attempt to access the friend request functionality through the UI.

Expected result: The request fails with an authentication error (e.g., 401 Unauthorized). No friend request is created. The user is redirected to the login page or receives an error indicating that authentication is required.

Test type: Functional test.
Priority: High.

---

### FRD-009

Test ID: FRD-009
Test objective: Verify that a user with an unverified email cannot send a friend request.
Prerequisites: User A is logged in but has not verified their email address. User B exists with a verified email.

Test steps:
1. User A logs in (if the application allows login before verification).
2. User A navigates to the user list or friend request section.
3. User A attempts to send a friend request to User B.

Expected result: The request fails or the user is redirected. The application requires verified users for friend-related features. The user receives a 403 Forbidden or is redirected to the email verification page. No friend request is created.

Test type: Functional test.
Priority: Medium.

---

## Document Information

Version: 1.0
Last updated: March 2026
Application: Chat Application (API + SPA)
