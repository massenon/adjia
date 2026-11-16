@extends('admin.master', ['menu' => 'payment'])
@section('title', isset($title) ? $title : '')
@section('content')
    <div id="table-url" data-url="{{ route('admin.currency_list') }}"></div>
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title">
                        <h2>{{ __('Payment Gateway') }}</h2>
                    </div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Payment Gateway') }}</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="customers__area bg-style mb-30">
                <div class="customers__table">
                    <table id="BlogTable" class="dataTableHover row-border data-table-filter table-style">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Image') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payment_gateways as $pg)
                                <tr>
                                    <td>{{ $pg->name }}</td>
                                    <td><img src="{{ asset(IMG_PAYMENT_GATEWAY . $pg->image) }}"
                                            alt="{{ $pg->name }}">
                                    </td>
                                    <td>
                                        <button class="btn-action " data-bs-toggle="modal"
                                            data-bs-target="#createModal{{ $pg->id }}">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                            @endforelse
                            <tr>
                                <td>{{ config('legacy-gateways.cod.name') }}</td>
                                <td>
                                    <img src="{{ asset(IMG_PAYMENT_GATEWAY . config('legacy-gateways.cod.image')) }}"
                                        alt="{{ config('legacy-gateways.cod.name') }}">
                                </td>
                                <td>
                                    <button class="btn-action " data-bs-toggle="modal"
                                        data-bs-target="#createModal{{ 'Cod' }}">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!--Row-->

    <!-- Modal -->
    @foreach ($payment_gateways as $pg)
        <div class="modal fade" id="createModal{{ $pg->id }}" tabindex="-1" role="dialog"
            aria-labelledby="createModalTitle{{ $pg->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-success">
                        <h5 class="modal-title text-white" id="editModalLongTitle">{{ $pg->name }}</h5>
                        <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form enctype="multipart/form-data" method="POST"
                        action="{{ route('admin.payment_gateway_update', $pg->slug) }}">
                        <div class="modal-body">
                            @csrf
                            <div class="input__group mb-25">
                                <label for="question">{{ __('Name') }}</label>
                                <input type="text" name="name" placeholder="{{ __('Name') }}"
                                    value="{{ $pg->name }}">
                            </div>
                            <div class="input__group mb-25">
                                <label for="exampleInputEmail1">{{ __('Thumbnail') }}</label>
                                <input type="file" class="putImage1" name="image" id="image">
                                <img class="admin_image" src="{{ asset(IMG_PAYMENT_GATEWAY . $pg->image) }}"
                                    id="target1" />
                            </div>
                            @if ($pg->slug == 'paypal')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Client ID') }}</label>
                                    <input type="text" name="paypal_client_id" value="{{ config('services.paypal.client_id') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Client Secret') }}</label>
                                    <input type="text" name="paypal_client_secret"
                                        value="{{ config('services.paypal.client_secret') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label>{{ __('Mode') }}</label>
                                    <select name="paypal_sandbox" id="">
                                        <option value="1" {{ config('legacy-gateways.paypal_sandbox') == ACTIVE ? 'selected' : '' }}>
                                            {{ __('Sandbox') }}</option>
                                        <option value="0" {{ config('legacy-gateways.paypal_sandbox') == INACTIVE ? 'selected' : '' }}>
                                            {{ __('Live') }}</option>
                                    </select>
                                </div>
                            @endif
                            @if ($pg->slug == 'stripe')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Key') }}</label>
                                    <input type="text" name="stripe_key" value="{{ config('services.stripe.key') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Secret') }}</label>
                                    <input type="text" name="stripe_secret" value="{{ config('services.stripe.secret') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'sslcommerz')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Key') }}</label>
                                    <input type="text" name="sslcz_store_id" value="{{ config('legacy-gateways.sslcz.store_id') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Secret') }}</label>
                                    <input type="text" name="sslcz_store_password"
                                        value="{{ config('legacy-gateways.sslcz.store_password') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'razorpay')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Key') }}</label>
                                    <input type="text" name="razorpay_key" value="{{ config('services.razorpay.key') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Secret') }}</label>
                                    <input type="text" name="razorpay_secret" value="{{ config('services.razorpay.secret') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'mollie')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Key') }}</label>
                                    <input type="text" name="mollie_key" value="{{ config('legacy-gateways.mollie_key') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'paystack')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Key') }}</label>
                                    <input type="text" name="paystack_public_key" value="{{ config('legacy-gateways.paystack.public_key') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Secret') }}</label>
                                    <input type="text" name="paystack_secret_key" value="{{ config('legacy-gateways.paystack.secret_key') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'instamojo')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Api Key') }}</label>
                                    <input type="text" name="im_api_key" value="{{ config('legacy-gateways.instamojo.api_key') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Auth Token') }}</label>
                                    <input type="text" name="im_auth_token" value="{{ config('legacy-gateways.instamojo.auth_token') }}">
                                </div>
                            @endif
                            @if ($pg->slug == 'bank')
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Bank Name') }}</label>
                                    <input type="text" name="bank_name" value="{{ config('legacy-gateways.bank.name') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Swift Code') }}</label>
                                    <input type="text" name="swift_code" value="{{ config('legacy-gateways.bank.swift_code') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Routing number') }}</label>
                                    <input type="text" name="bank_routing_number"
                                        value="{{ config('legacy-gateways.bank.routing_number') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Account number') }}</label>
                                    <input type="text" name="bank_account_number"
                                        value="{{ config('legacy-gateways.bank.account_number') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Account Holder Name') }}</label>
                                    <input type="text" name="bank_account_holder_name"
                                        value="{{ config('legacy-gateways.bank.account_holder_name') }}">
                                </div>
                                <div class="input__group mb-25">
                                    <label for="exampleInputEmail1">{{ __('Branch') }}</label>
                                    <input type="text" name="bank_account_branch"
                                        value="{{ config('legacy-gateways.bank.account_branch') }}">
                                </div>
                            @endif
                            <div class="input__group mb-25">
                                <label>{{ __('Visibility') }}</label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="status" class="custom-control-input"
                                        id="customSwitch1" value="1" {{ $pg->status == ACTIVE ? 'checked' : '' }}>
                                    <label class="custom-control-label"
                                        for="customSwitch1">{{ __('Click here to check/uncheck visibility.') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger me-2"
                                data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
    <div class="modal fade" id="createModalCod" tabindex="-1" role="dialog" aria-labelledby="createModalTitleCod"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white" id="editModalLongTitle">{{ config('legacy-gateways.cod.name') }}</h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form enctype="multipart/form-data" method="POST"
                    action="{{ route('admin.payment_gateway_update', 'cod') }}">
                    <div class="modal-body">
                        @csrf
                        <div class="input__group mb-25">
                            <label for="question">{{ __('Name') }}</label>
                            <input type="text" name="name" placeholder="{{ __('Name') }}"
                                value="{{ config('legacy-gateways.cod.name') }}">
                        </div>
                        <div class="input__group mb-25">
                            <label for="exampleInputEmail1">{{ __('Thumbnail') }}</label>
                            <input type="file" class="putImage1" name="image" id="image">
                            <img class="admin_image" src="{{ asset(IMG_PAYMENT_GATEWAY . config('legacy-gateways.cod.image')) }}"
                                id="target1" />
                        </div>

                        <div class="input__group mb-25">
                            <label>{{ __('Visibility') }}</label>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" name="status" class="custom-control-input" id="customSwitch1"
                                    value="1" {{ config('legacy-gateways.cod.status') == ACTIVE ? 'checked' : '' }}>
                                <label class="custom-control-label"
                                    for="customSwitch1">{{ __('Click here to check/uncheck visibility.') }}</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger me-2"
                            data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
