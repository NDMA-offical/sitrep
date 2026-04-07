<style>
    .agriculture-heading{
        /* text-align: left; */
            font-weight: bold;
            color: black;
            font-size: 28px;
            border: 3px solid grey;
            padding: 20px;
            width: 600px;
            margin: 26px auto;
            background-color: #def9ff;
    }
    .agriculture-heading small{
        font-size: 13px;
        font-weight: normal;
    }
    .agriculture-card{
        text-align: justify;
        padding: 0;
        font-size: 19px;
    }
    @media (max-width: 576px) {
        .agriculture-heading{
             width: 300px;
             font-size: 20px
        }
    }
</style>
<div class="page-content">
    <section class="row">
        <div class="col-md-12">
            <div class="container-fluid">
                <div class="row g-4">
                    @if(isset($agriculture))
                        <div class="col-md-12">
                            <h3 class="agriculture-heading px-3">Expected Impact - Agriculture</br>
                            <!-- <h3 class="agriculture-heading px-3">Assessed Loss - Agriculture </br> -->
                                <small>Last Updated At: {{$agriculture->last_updated_at->format('d M Y')}}</small>
                            </h3>
                        </div>
                        {{-- Image One --}}
                        <div class="col-md-8 offset-md-2 mt-0">
                            <div class="card p-3 bg-white ">
                                @if(isset($agriculture) && $agriculture->image_one)
                                    <img src="{{ asset('storage/uploads/image-ones/' . $agriculture->image_one) }}" 
                                        alt="Image One" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                @endif

                                <div class="card-body agriculture-card" style="border-bottom: 1px solid #0d6efd">
                                    <p class="card-text">
                                        {!! isset($agriculture) ? $agriculture->description_one : '' !!}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Image Two --}}
                        <div class="col-md-8 offset-md-2 mt-0">
                            <div class="card p-3 bg-white ">
                                @if(isset($agriculture) && $agriculture->image_two)
                                    <img src="{{ asset('storage/uploads/image-twos/' . $agriculture->image_two) }}" 
                                        alt="Image Two" class="card-img-top rounded-top" style="object-fit: fill;border: 1px solid #0d6efd">
                                @endif

                                <div class="card-body agriculture-card">
                                    <p class="card-text">
                                        {!! isset($agriculture) ? $agriculture->description_two : '' !!}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>