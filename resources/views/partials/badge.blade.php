@php
    $token = $status instanceof \App\Enums\WorkflowStatus ? $status->token() : (string) $status;
    $label = $status instanceof \App\Enums\WorkflowStatus ? $status->value : (string) $status;
@endphp
<span class="badge badge-{{ $token }}">{{ $label }}</span>