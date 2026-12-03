<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate — {{ $certificate->enrollment->course->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;padding:35px;background:#f3f1eb;color:#263b31;font-family:'DM Sans',sans-serif}.certificate-actions{max-width:1100px;margin:0 auto 18px;display:flex;justify-content:space-between;align-items:center}.certificate-actions a,.certificate-actions button{border:0;background:#193c32;color:white;padding:12px 18px;font:600 12px 'DM Sans',sans-serif;text-decoration:none;cursor:pointer}.certificate{position:relative;max-width:1100px;min-height:700px;margin:auto;padding:58px;display:grid;place-items:center;background:#fff;border:1px solid #d8d2c2;box-shadow:0 22px 60px #27382b15}.certificate:before{content:'';position:absolute;inset:14px;border:1px solid #c0a878;pointer-events:none}.certificate-content{max-width:800px;text-align:center}.certificate img{width:66px;height:66px;object-fit:contain}.certificate-brand{margin:13px 0 27px;color:#a08250;font-size:10px;font-weight:700;letter-spacing:.23em;text-transform:uppercase}.certificate h1{margin:0;color:#193c32;font:500 clamp(38px,6vw,64px)/1.1 'Playfair Display',Georgia,serif}.certificate-kicker{margin:18px 0 6px;color:#879188;font-size:11px;letter-spacing:.1em;text-transform:uppercase}.certificate-recipient{margin:12px 0;color:#2a4438;font:500 clamp(28px,4vw,40px) 'Playfair Display',Georgia,serif}.certificate-course{margin:13px auto;max-width:700px;color:#957849;font:500 clamp(22px,3vw,34px) 'Playfair Display',Georgia,serif}.certificate-description{max-width:650px;margin:14px auto;color:#68766d;font-size:13px;line-height:1.8}.certificate-signature{width:200px;margin:54px auto 10px;padding-top:10px;border-top:1px solid #af9c75;color:#617166;font-size:10px}.certificate-number{margin-top:22px;color:#96998d;font-size:9px;letter-spacing:.13em}.certificate-date{margin-top:4px;color:#777f77;font-size:11px}@media(max-width:600px){body{padding:15px}.certificate{min-height:650px;padding:35px 24px}.certificate:before{inset:8px}.certificate-actions{padding:0 3px}.certificate-signature{margin-top:39px}}@media print{@page{size:landscape;margin:0}body{padding:0;background:#fff}.certificate-actions{display:none}.certificate{max-width:none;min-height:100vh;border:0;box-shadow:none;break-inside:avoid}.certificate:before{inset:22px}}
    </style>
</head>
<body>
    <nav class="certificate-actions"><a href="{{ route('student.courses.show', $certificate->enrollment->course) }}">← Return to course</a><button type="button" onclick="window.print()">Print / Save as PDF</button></nav>
    <main class="certificate"><div class="certificate-content">
        <img src="{{ asset('images/rhema-mark.png') }}" alt="Rhema Bible College">
        <p class="certificate-brand">Rhema Bible College · Online Learning</p>
        <h1>Certificate<br>of Completion</h1>
        <p class="certificate-kicker">This is to certify that</p>
        <p class="certificate-recipient">{{ $certificate->enrollment->user->name }}</p>
        <p class="certificate-description">has completed the course of study</p>
        <p class="certificate-course">{{ $certificate->enrollment->course->title }}</p>
        <p class="certificate-description">in recognition of dedication to study and growth in biblical understanding.</p>
        <p class="certificate-signature">Rhema Bible College</p>
        <p class="certificate-date">Issued {{ $certificate->issued_at->format('F j, Y') }}</p>
        <p class="certificate-number">CERTIFICATE {{ $certificate->certificate_number }}</p>
    </div></main>
</body>
</html>
