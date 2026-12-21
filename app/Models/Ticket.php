<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

class Ticket extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    public const DEPARTMENTS = [
        'technical' => 'Technical Support',
        'billing' => 'Billing',
        'sales' => 'Sales',
        'support' => 'General Support',
    ];

    public const PRIORITIES = [
        'low' => [
            'label' => 'Low',
            'first_response_hours' => 24,
            'resolution_hours' => 72,
        ],
        'medium' => [
            'label' => 'Medium',
            'first_response_hours' => 12,
            'resolution_hours' => 48,
        ],
        'high' => [
            'label' => 'High',
            'first_response_hours' => 4,
            'resolution_hours' => 24,
        ],
    ];

    public const SLA_STATUSES = ['pending', 'met', 'breached'];

    protected $guarded = [];

    protected $casts = [
        'first_response_due_at' => 'datetime',
        'resolution_due_at' => 'datetime',
        'first_responded_at' => 'datetime',
        'resolved_at' => 'datetime',
        'escalated_at' => 'datetime',
    ];

    public static function departmentOptions(): array
    {
        return self::DEPARTMENTS;
    }

    public static function priorityOptions(): array
    {
        return self::PRIORITIES;
    }

    public static function departmentKeys(): array
    {
        return array_keys(self::DEPARTMENTS);
    }

    public static function priorityKeys(): array
    {
        return array_keys(self::PRIORITIES);
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function applySlaTargets(?Carbon $anchor = null): self
    {
        $anchor ??= $this->created_at instanceof Carbon ? $this->created_at : now();
        $priority = self::PRIORITIES[$this->priority] ?? self::PRIORITIES['medium'];

        $this->first_response_due_at = $anchor->copy()->addHours($priority['first_response_hours']);
        $this->resolution_due_at = $anchor->copy()->addHours($priority['resolution_hours']);
        $this->refreshSlaStatus();

        return $this;
    }

    public function markStaffResponse(?Carbon $respondedAt = null): self
    {
        $respondedAt ??= now();

        if ($this->first_responded_at === null) {
            $this->first_responded_at = $respondedAt;
        }

        $this->refreshSlaStatus($respondedAt);

        return $this;
    }

    public function markResolved(?Carbon $resolvedAt = null): self
    {
        $this->resolved_at = $resolvedAt ?? now();
        $this->refreshSlaStatus($this->resolved_at);

        return $this;
    }

    public function refreshSlaStatus(?Carbon $checkedAt = null): self
    {
        $checkedAt ??= now();

        if ($this->status === 'closed' && $this->resolved_at !== null) {
            $missedFirstResponse = $this->first_response_due_at !== null
                && ($this->first_responded_at === null || $this->first_responded_at->greaterThan($this->first_response_due_at));
            $missedResolution = $this->resolution_due_at !== null && $this->resolved_at->greaterThan($this->resolution_due_at);

            $this->sla_status = $missedFirstResponse || $missedResolution ? 'breached' : 'met';

            return $this;
        }

        if ($this->first_responded_at === null && $this->first_response_due_at !== null && $checkedAt->greaterThan($this->first_response_due_at)) {
            $this->sla_status = 'breached';

            return $this;
        }

        if ($this->resolution_due_at !== null && $checkedAt->greaterThan($this->resolution_due_at)) {
            $this->sla_status = 'breached';

            return $this;
        }

        $this->sla_status = $this->first_responded_at !== null ? 'met' : 'pending';

        return $this;
    }

    public function isSlaBreached(): bool
    {
        $this->refreshSlaStatus();

        return $this->sla_status === 'breached';
    }
}
