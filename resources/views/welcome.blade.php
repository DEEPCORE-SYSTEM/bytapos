@extends('layouts.home')
@section('title', config('app.name'))
@section('content')
    @php
        $business_logo = Session::get('business.logo');
        $business_logo_exists = ! empty($business_logo)
            && file_exists(public_path('uploads/business_logos/'.$business_logo));
        $business_name = Session::get('business.name', env('APP_TITLE', config('app.name')));
    @endphp
    <style>
        .welcome-page {
            position: relative;
            min-height: calc(100svh - 54px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            overflow: hidden;
            background: #082845;
        }

        .welcome-title {
            position: relative;
            z-index: 2;
            margin: 0 0 50px;
            color: #f8fbff !important;
            font-size: 80px !important;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: 3px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .welcome-logo-wrap {
            position: relative;
            z-index: 1;
            width: 100%;
            text-align: center;
        }

        .welcome-logo {
            width: 90%;
            max-width: 520px;
            max-height: 520px;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 12px 28px rgba(0, 209, 255, 0.18));
        }

        .welcome-rule {
            position: relative;
            z-index: 2;
            width: 200px;
            height: 3px;
            margin: 0 auto 40px;
            background: #10cce8;
            opacity: 0.7;
        }

        .welcome-rule-bottom {
            margin: 40px auto 0;
        }

        @media (max-width: 1024px) {
            .welcome-title {
                font-size: 56px !important;
            }
        }

        @media (max-width: 768px) {
            .welcome-title {
                margin-bottom: 40px;
                font-size: 44px !important;
                letter-spacing: 2px;
            }

            .welcome-logo {
                max-width: 400px;
            }

            .welcome-rule {
                width: 150px;
            }
        }

        @media (max-width: 480px) {
            .welcome-page {
                padding: 40px 16px;
            }

            .welcome-title {
                margin-bottom: 30px;
                font-size: 32px !important;
                letter-spacing: 1px;
            }

            .welcome-logo {
                max-width: 320px;
            }

            .welcome-rule {
                width: 100px;
            }
        }
    </style>

    <main class="welcome-page">
        <div class="welcome-rule"></div>
        <div class="welcome-logo-wrap">
            @if ($business_logo_exists)
                <img src="{{ asset('uploads/business_logos/'.$business_logo) }}" alt="{{ $business_name }}" class="welcome-logo">
            @else
                <div class="welcome-title">{{ $business_name }}</div>
            @endif
        </div>
        <div class="welcome-rule welcome-rule-bottom"></div>
    </main>
@endsection
