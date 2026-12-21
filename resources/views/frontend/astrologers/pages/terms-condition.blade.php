@extends('frontend.astrologers.layout.master')
@section('content')
    <div class="pt-1 pb-1 bg-red d-md-block astroway-breadcrumb">
        <div class="container">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform: capitalize; ">
                        <span class="text-white breadcrumbs">
                            <a href="{{route('front.astrologerindex')}}" style="color:white;text-decoration:none">
                                <i class="fa fa-home font-18"></i>
                            </a>
                            <i class="fa fa-chevron-right"></i> Terms &amp; Conditions
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="ds-head-body">
        <div class="container">
            <div class="row">
                <div class="col-md-12 mt-5">
                    @if (!empty($terms))
                        <h2 class="h2 font-weight-bold color-off-black mb-4 cat-heading">{{ $terms->title }}</h2>
                        {!! $terms->description !!}
                    @else
                        <h2 class="h2 font-weight-bold color-off-black mb-4 cat-heading">Terms &amp; Conditions</h2>
                        <p class="text-muted">Terms &amp; Conditions content is not available yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
