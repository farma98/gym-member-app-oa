@extends('layouts.home.index', ['title' => 'Audit Log Data', 'submenu' => 'audit_log', 'page' => 'audit_log'])
@include('pages.home.audit_log.css')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y" x-data="auditLogData" x-init="init()">

        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" :breadcrumb3="$data['breadcrumb'][2]['name'] ?? ''"
            :link3="$data['breadcrumb'][2]['link'] ?? '#'" />

        <x-datatable :title="$data['title']" table-id="datatable">
            <x-slot name="thead">
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Option</th>
                </tr>
            </x-slot>
        </x-datatable>

        <x-detail modalId="modalDetail">
            <div class="col-12">
                <table class="table table-striped table-hover table-sm align-middle mb-0">
                    <tbody id="detail-user-body">
                        <tr>
                            <th>Name</th>
                            <th id="detail-name"></th>
                        </tr>
                        <tr>
                            <th>Description</th>
                            <td id="detail-description"></td>
                        </tr>
                        <tr>
                            <th>Data</th>
                            <td id="detail-data" style="white-space: pre-wrap;"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-detail>

    </div>
@endsection

@include('pages.home.audit_log.js')
