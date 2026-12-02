<?php

namespace App\Modules\Security\Audit;

use Bambamboole\LaravelOidc\Server\Shared\Audit\AuditRecord;
use Bambamboole\LaravelOidc\Server\Shared\Audit\AuditSink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseAuditSink implements AuditSink
{
    public function record(AuditRecord $record): void
    {
        DB::table('security_events')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $record->userId,
            'organization_id' => isset($record->context['organization_id']) && Str::isUuid((string) $record->context['organization_id'])
                ? (string) $record->context['organization_id']
                : null,
            'event' => (string) $record->type->value,
            'outcome' => $record->failure ? 'failure' : 'success',
            'ip_address' => $record->ip,
            'user_agent' => $record->userAgent,
            'context' => json_encode(array_filter([
                ...$record->context,
                'client_id' => $record->clientId,
                'session_id' => $record->sid,
            ], static fn (mixed $value): bool => $value !== null), JSON_THROW_ON_ERROR),
            'created_at' => $record->occurredAt,
        ]);
    }
}
