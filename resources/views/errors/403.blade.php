@extends('errors.layout')

@section('code', '403')
@section('icon', 'bx-shield-x')
@section('badge_id', 'Akses Terbatas')
@section('badge_en', 'Restricted Access')
@section('title_id', 'Akses Ditolak')
@section('title_en', 'Access Denied')
@section('description_id', 'Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.')
@section('description_en', 'You do not have permission to view this page or perform this action.')
@section('action_mode', 'back')
@if (isset($exception) && $exception->getMessage() && $exception->getMessage() !== 'Forbidden')
    @section('detail', $exception->getMessage())
@endif
