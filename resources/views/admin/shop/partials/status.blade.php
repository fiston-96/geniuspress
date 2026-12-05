{{-- Pastille d'état d'un document : $status, $label --}}
<span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
    'bg-slate-100 text-slate-700' => $status === 'draft',
    'bg-sky-50 text-sky-800' => $status === 'ordered',
    'bg-amber-50 text-amber-800' => $status === 'partial',
    'bg-emerald-50 text-emerald-800' => in_array($status, ['received', 'done'], true),
    'bg-red-50 text-red-700' => $status === 'cancelled'])>{{ $label }}</span>
