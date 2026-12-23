@extends('errors.layout')

@php
    $status = method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    $original = $exception->getPrevious() ?: $exception;
    $showDetails = false;
    try {
        $showDetails = auth()->check() && auth()->user()->isAdmin();
    } catch (\Throwable $e) {
        $showDetails = false;
    }
@endphp

@section('code', $status)
@section('title', $status === 503 ? 'الموقع تحت الصيانة' : 'حدث خطأ غير متوقع')
@section('message', $status === 503
    ? 'نقوم بتحديث المنصة الآن، وسنعود خلال دقائق. شكراً لصبرك.'
    : 'نعتذر عن هذا الخطأ، وتم تسجيله تلقائياً لفريق الدعم. حدّث الصفحة وأعد المحاولة، وإن استمرت المشكلة أرسل لنا صورة من هذه الشاشة.')

@section('details')
    @if($showDetails)
    <details>
        <summary>تفاصيل فنية (تظهر للمدير العام فقط)</summary>
        <div><strong>{{ class_basename($original) }}</strong></div>
        <div>{{ \Illuminate\Support\Str::limit($original->getMessage(), 400) }}</div>
        <div>{{ basename($original->getFile()) }}:{{ $original->getLine() }}</div>
        <div>{{ request()->method() }} {{ request()->path() }} · {{ now()->format('Y-m-d H:i:s') }}</div>
    </details>
    @endif
@endsection
