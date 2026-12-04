<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LeaveStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private LeaveRequest $request, private string $status) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'leave_'.$this->status,
            'title' => 'Leave request '.$this->status,
            'message' => "Your {$this->request->leaveType->name} leave ({$this->request->start_date->format('M d')} - {$this->request->end_date->format('M d, Y')}) was {$this->status}.".($this->request->remarks ? ' Remarks: '.$this->request->remarks : ''),
            'leave_request_id' => $this->request->id,
        ];
    }
}
