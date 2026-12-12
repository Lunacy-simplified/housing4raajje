{{-- 404: the address doesn't match any page (or a record in it doesn't exist). --}}
@extends('layouts.error')

@section('title', 'Page not found')
@section('tone', 'primary')
@section('code', '404')
@section('eyebrow', 'Page not found')
@section('heading', 'Well, this is awkward.')
@section('message', "We looked behind the sofa and under the paperwork. This page isn't here. It may have moved, or the link may be wrong.")

@section('icon')
    <path d="M8 16l14-5 20 5 14-5v38l-14 5-20-5-14 5z" />
    <path d="M22 11v38M42 16v38" opacity=".35" />
    <circle cx="32" cy="31" r="7" />
    <path d="M37 36l6 6" />
@endsection
