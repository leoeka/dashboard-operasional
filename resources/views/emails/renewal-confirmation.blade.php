<!DOCTYPE html>
<html lang="id">
<body style="margin:0; padding:24px; background:#f8fafc; font-family:Arial, sans-serif; color:#0f172a;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:28px;">
        <p style="margin:0 0 12px; font-size:14px;">Yth. {{ $clientName }},</p>
        @foreach (preg_split('/\R{2,}/', trim($body)) as $paragraph)
            <p style="margin:0 0 12px; font-size:14px; line-height:1.6;">{!! nl2br(e($paragraph)) !!}</p>
        @endforeach
        <p style="margin:20px 0 0; font-size:14px;">Salam,<br>{{ config('app.name') }}</p>
    </div>
</body>
</html>
