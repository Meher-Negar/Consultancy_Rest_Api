# NotificationEmailTrait

A reusable trait that provides common notification and email sending functionality for Laravel controllers.

## Features

- Send notifications to multiple users
- Send emails to users
- Handle student assignment notifications and emails
- Get admin user IDs
- Get site name from settings
- Transaction support for notification and email operations

## Usage

### 1. Include the trait in your controller

```php
<?php

namespace App\Http\Controllers;

use App\Traits\NotificationEmailTrait;

class YourController extends Controller
{
    use NotificationEmailTrait;
    
    protected $notificationService;
    protected $emailService;
    
    public function __construct(NotificationService $notificationService, EmailService $emailService)
    {
        $this->notificationService = $notificationService;
        $this->emailService = $emailService;
    }
}
```

### 2. Available Methods

#### sendAssignmentOrFollowUpNotifications()
Send notification and email for student assignment or follow-up creation.

```php
// For student assignment
$this->sendAssignmentOrFollowUpNotifications(
    studentId: $student->id,
    studentName: $student->name,
    counsellorId: $counsellor->id,
    counsellorName: $counsellor->name,
    forFollowUp: false,
    nextDate: null,
    actionUrl: "/students/{$student->id}" // optional
);

// For follow-up creation
$this->sendAssignmentOrFollowUpNotifications(
    studentId: $student->id,
    studentName: $student->name,
    counsellorId: $counsellor->id,
    counsellorName: $counsellor->name,
    forFollowUp: true,
    nextDate: $followUp->next_date,
    actionUrl: "/students/{$student->id}" // optional
);
```

#### sendStudentAssignmentNotifications()
Send notification and email for student assignment (legacy method for backward compatibility).

#### sendNotificationToUsers()
Send custom notification to multiple users.

```php
$this->sendNotificationToUsers(
    userIds: [1, 2, 3],
    type: "info",
    title: "Custom Title",
    message: "Custom message",
    action: "/custom/action" // optional
);
```

#### sendEmailToUser()
Send email to a specific user.

```php
$this->sendEmailToUser(
    recipientId: $userId,
    subject: "Email Subject",
    body: "Email body content"
);
```

#### getAdminUserIds()
Get all admin user IDs.

```php
$adminIds = $this->getAdminUserIds();
```

#### getSiteName()
Get site name from settings.

```php
$siteName = $this->getSiteName();
```

#### sendNotificationAndEmailWithTransaction()
Send notification and email with database transaction support.

```php
$success = $this->sendNotificationAndEmailWithTransaction(
    function() {
        // Notification callback
        return $this->sendNotificationToUsers([1, 2], "info", "Title", "Message");
    },
    function() {
        // Email callback
        return $this->sendEmailToUser(1, "Subject", "Body");
    }
);
```

## Example Implementation

### Student Assignment - Before (without trait)
```php
// Get admin users
$adminUsers = User::role('admin')->pluck('id')->toArray();
$userIds = array_unique(array_merge($adminUsers, [$counsellorId]));

// Send notification
$this->notificationService->sendNotificationToMultipleUsers(
    userIds: $userIds,
    type: "info",
    title: "Study Abroad: Student assign",
    message: "Student: $studentName has assigned to Counsellor: $counsellorName successfully.",
    action: "/students/$studentId"
);

// Send email
$setting = Setting::first();
$this->emailService->sendEmail(
    sender: request()->user(),
    recipientId: $counsellorId,
    subject: "$setting->site_name: Student assign",
    body: "Student: $studentName has assigned to Counsellor: $counsellorName successfully. Visit this url: " . env('FRONTEND_URL') . "/dashboard/students/$studentId"
);
```

### Student Assignment - After (with trait)
```php
$this->sendAssignmentOrFollowUpNotifications(
    studentId: $studentId,
    studentName: $studentName,
    counsellorId: $counsellorId,
    counsellorName: $counsellorName,
    forFollowUp: false
);
```

### Follow-up Creation - Before (without trait)
```php
// Send notification
$this->notificationService->sendNotificationToMultipleUsers(
    userIds: [$counsellorId],
    type: "info",
    title: "Study Abroad: Follow up created",
    message: "Follow up created to Counsellor: $counsellorName successfully with $studentName for date: $nextDate",
    action: "/students/$studentId"
);

// Send email
$this->emailService->sendEmail(
    sender: request()->user(),
    recipientId: $counsellorId,
    subject: "Study Abroad: Follow up Created",
    body: "Follow up assigned to Counsellor: $counsellorName successfully on date $nextDate"
);
```

### Follow-up Creation - After (with trait)
```php
$this->sendAssignmentOrFollowUpNotifications(
    studentId: $studentId,
    studentName: $studentName,
    counsellorId: $counsellorId,
    counsellorName: $counsellorName,
    forFollowUp: true,
    nextDate: $nextDate
);
```

## Benefits

1. **Code Reusability**: Eliminate duplicate code across controllers
2. **Consistency**: Ensure consistent notification and email formats
3. **Maintainability**: Centralize notification/email logic for easier updates
4. **Type Safety**: Use named parameters for better code clarity
5. **Error Handling**: Built-in transaction support for data consistency

## Usage Examples

### FollowUpController Example

```php
<?php

namespace App\Http\Controllers;

use App\Traits\NotificationEmailTrait;

class FollowUpController extends Controller
{
    use NotificationEmailTrait;
    
    // ... constructor and other methods
}
```

### FollowUpService Example

```php
<?php

namespace App\Services;

use App\Traits\NotificationEmailTrait;

class FollowUpService
{
    use NotificationEmailTrait;
    
    protected $notificationService;
    protected $emailService;
    protected $calendarService;

    public function setServices(NotificationService $notificationService, EmailService $emailService, GoogleCalendarServices $calendarService)
    {
        $this->notificationService = $notificationService;
        $this->emailService = $emailService;
        $this->calendarService = $calendarService;
        return $this;
    }
    
    // ... other methods
}
```

**Important**: Services must be set using `setServices()` method before using trait methods. The service now handles all calendar operations internally.

## Requirements

- Laravel 8+
- Spatie Permission package (for role-based functionality)
- NotificationService and EmailService must be injected into the controller 
