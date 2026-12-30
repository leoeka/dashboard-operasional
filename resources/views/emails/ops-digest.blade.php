<!DOCTYPE html>
<html lang="id">
<body style="margin:0; padding:24px; background:#f8fafc; font-family:Arial, sans-serif; color:#0f172a;">
    <div style="max-width:620px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <p style="margin:0 0 4px; font-size:12px; color:#64748b;">Notifikasi internal · Finance & Website Klien</p>
        <h1 style="margin:0 0 16px; font-size:18px;">{{ $alerts->count() }} hal perlu perhatian</h1>
        @foreach ($alerts as $alert)
            @php($color = ['danger' => '#dc2626', 'warning' => '#d97706'][$alert->level] ?? '#2563eb')
            <div style="border-left:4px solid {{ $color }}; padding:8px 12px; margin:0 0 10px; background:#f8fafc; border-radius:6px;">
                <p style="margin:0; font-size:14px; font-weight:bold;">{{ $alert->title }}</p>
                @if ($alert->message)
                    <p style="margin:4px 0 0; font-size:13px; color:#475569;">{{ $alert->message }}</p>
                @endif
                @if ($alert->url)
                    <p style="margin:6px 0 0; font-size:13px;"><a href="{{ url($alert->url) }}" style="color:#4f46e5;">Buka di dashboard</a></p>
                @endif
            </div>
        @endforeach
        <p style="margin:16px 0 0; font-size:12px; color:#94a3b8;">Email ini hanya untuk tim internal. Klien tidak menerima email apa pun tanpa persetujuan admin.</p>
    </div>
</body>
</html>
