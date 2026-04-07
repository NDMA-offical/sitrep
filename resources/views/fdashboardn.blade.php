<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SITREP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
    html, body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        height: 100%;
    }
    .right-section {
        border-left: 4px solid #41b8d6 !important;
    }
    .top-heading {
        padding: 14px;
        background: #ffefc0;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
    }
    .btn-link {
        background: #ffefc0;
        color: #000;
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        text-decoration: none
    }
    .btn-link:hover {
        background: #ffefc0;
        color: #000;
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    .card {
        border: none;
    }
    .death-map-card{
      border: 1px solid #fb5b6ad9;
    }
    .map-card{
        background: #fb5b6a;
        padding: 2px;
        text-align: center;
        color: #fff;
    }
    .injuried-card-content{
      border: 1px solid #8fb6ff;
    }
    .map-card-injuried{
        background: #8fb6ff;
        padding: 2px;
        text-align: center;
    }
    .table-secondary{
        --bs-table-bg: #fd913752;
    }


    .container-fluid {

      text-align: center;
    }

    .title-wrapper {
      padding: 2px 60px;
      color: black;
      font-size: 2.4rem;
      font-weight: bold;
      background: #b1baff;
      background-size: 800% 800%;
    
    
      display: inline-block;
      width: 100%;
    }

    /* Gradient animation */
    @keyframes bgGradientMove {
      0% {
        background-position: 0% 50%;
      }
      50% {
        background-position: 100% 50%;
      }
      100% {
        background-position: 0% 50%;
      }
    }

    .loss-summary {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 30px;
        background-image: linear-gradient(rgb(255 255 255 / 80%), rgb(151 179 253 / 91%)), url(/mazer/static/images/icons/bg1.png);
        background-size: cover;
        background-position: center;
        color: #fff;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .loss-summary2 {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 30px;
            background-image: linear-gradient(rgb(255 255 255 / 80%), rgb(255 157 157 / 97%)), url(/mazer/static/images/icons/bg2.png);
        background-size: cover;
        background-position: center;
        color: #fff;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .loss-icon img {
        width: 120px;
        font-size: 3rem;
        
    }
    .loss-icon2 img {
        width: 500px;
        font-size: 3rem;
        /* animation: pulse 2s infinite; */
    }

    .loss-content {
      text-align: center;
    }

    .loss-title {
      margin: 0;
      font-size: 1.8rem;
      font-weight: bold;
      color: black;
      font-size: 28px;
    }

    .loss-details {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }

    .loss-details span strong , .loss-details span{
        background:#d2f6ff;
        font-weight: 700;
        font-size: 24px;
        color: black;
        padding: 6px 13px;
        border-radius: 9px;
    }
    .loss-details2 {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }
    .loss-details2 span strong , .loss-details2 span{
        background:#feff8a;
        font-weight: 700;
        font-size: 24px;
        color: black;
        padding: 6px 13px;
        border-radius: 9px;
    }

    .loss-details3 span strong , .loss-details3 span{
      background:#74e7da;
      font-weight: 700;
      font-size: 24px;
      color: black;
      padding: 6px 13px;
      border-radius: 9px;
    }
    .loss-details3 {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }

    .loss-details4 span strong , .loss-details4 span{
      background:#ffd4d3;
      font-weight: 700;
      font-size: 24px;
      color: black;
      padding: 6px 13px;
      border-radius: 9px;
    }
    .loss-details4 {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }

    .loss-details5 span strong , .loss-details5 span{
      background:#eed6d2;
      font-weight: 700;
      font-size: 24px;
      color: black;
      padding: 6px 13px;
      border-radius: 9px;
    }
    .loss-details5 {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }

    .loss-details6 span strong , .loss-details6 span{
      background:#ffea95;
      font-weight: 700;
      font-size: 24px;
      color: black;
      padding: 6px 13px;
      border-radius: 9px;
    }
    .loss-details6 {
      margin-top: 8px;
      font-size: 1.1rem;
      display: flex;
      gap: 20px;
      justify-content: center;
    }



    /* Optional subtle animation */
    @keyframes pulse {
      0%, 100% {
        transform: scale(1);
        opacity: 1;
      }
      50% {
        transform: scale(1.1);
        opacity: 0.9;
      }
    }



    .loss-date {
      color: #a96e00;
      background: #ffffff82;
      font-weight: bold;
      font-family: cursive;
    }


    .province-punjab td {
      background-color:#f3e9ff; /* Light Blue */
    }

    .province-sindh td {
      background-color: #a1e7e599; /* Light Green */
    }

    .province-balochistan td {
      background-color: #e1e4ff !important; /* Light Yellow */
    }


    .province-kp td {
      background-color: #fce4ec!important; /* Light Pink */
    }

    .province-ajk td {
      background-color: #cafffa !important; /* Light Purple */
    }

    .province-gb td {
      background-color: #f3e5f5!important; /* Lilac */
    }

    .province-ict td {
      background-color: #f1f8e9!important; /* Pale Green */
    }
    .province-punjab {
      background-color:#f3e9ff !important; /* Light Blue */
    }

    .province-sindh {
      background-color: #a1e7e599 !important; /* Light Green */
    }

    .province-balochistan {
      background-color: #e1e4ff !important; /* Light Yellow */
    }


    .province-kp {
      background-color: #fce4ec!important; /* Light Pink */
    }

    .province-ajk {
      background-color: #cafffa !important; /* Light Purple */
    }

    .province-gb {
      background-color: #f3e5f5!important; /* Lilac */
    }

    .province-ict {
      background-color: #f1f8e9!important; /* Pale Green */
    }
        
        tr.grand-total td {
        background: #bbd3ff;
    }


    hr {
        width: 322px;
        height: 4px; /* Example height */
        margin: 20px auto;
        background-color: #000; /* Optional: adds visible color */
        border: none; /* Optional: removes default border */
    }
    td,th {
        padding: 3px !important;
    }
    .vl{
      vertical-align: middle!important;
    }
    img.icon_mf {
        width: 30px;
    }


    .title-wrapper {
        font-size: 28px;
        font-weight: bold;
        padding: 10px 0;
    }

    .archive-link {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        text-decoration: none;
        color: #007bff;
        font-size: 16px;
        background: white;
        padding: 6px;
    }

    .loss-icon img.house {
        width: 200px;
        font-size: 3rem;
    }

    .inner_img{
        width: 30px;
        height: 30px;
        vertical-align: middle;
    }
    .map-modal{
      border: 4px solid #20781e;
    }
    .map-modal-header{
      background: #20781e;
      color: #fff;
      justify-content: center;
      padding: 10px;
      border-radius: 3px;
      text-align: center;
    }
    .map-modal-header h5{
        font-size: 1rem;
    }
    .map-body{
      padding: 1px;
    }
    .model-date{
      margin-bottom: 0px;
      padding-left: 14px;
    }
    #map{
        /* height: 10vh !important; */
    }
    #bg-video {
      position: fixed;
      top: 0;
      left: 0;
      min-width: 100%;
      min-height: 100%;
      object-fit: cover;
      z-index: -2; /* keep behind everything */
  }

  .video-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(255,255,255,0.6); /* adjust opacity for readability */
      z-index: -1;
  }
  @media (max-width: 576px) {
      .heading{
        width: 100%;
        margin-top: -37px;
      }
      .form-filter{
            margin-top: 31px;
        width: 100%;
      }
      input[type="date"] {
        max-width: 90px;
      }
    }

</style>
  
</head>
<body>
        <!-- Background Video -->
    <!-- <video autoplay muted loop playsinline id="bg-video">
        <source src="{{ asset('/mazer/static/images/logo/bg.mp4') }}" type="video/mp4">
        Your browser does not support HTML5 video.
    </video> -->

    <!-- Optional overlay for readability -->
    <!-- <div class="video-overlay"></div> -->

    <div class="page-content main-div">
      <section class="row">
        <div class="col-md-12">
          <div class="container-fluid position-fixed top-0 start-0 w-100 py-2 shadow-sm" style="background:#b8dbff; z-index: 1050;">

            <div class="d-flex align-items-center justify-content-between">
                
              <!-- Left Form -->
              <form class="d-flex align-items-center form-filter" style="gap:10px;" method="GET">

                  <div class="d-flex align-items-center">
                      <label for="from_date" class="form-label me-2 mb-0 small">From:</label>
                      <input type="date" 
                            id="from_date"
                            class="form-control form-control-sm" 
                            name="from_date" 
                            value="{{ request('from_date') }}" 
                            required>
                  </div>

                  <div class="d-flex align-items-center">
                      <label for="to_date" class="form-label me-2 mb-0 small">To:</label>
                      <input type="date" 
                            id="to_date"
                            class="form-control form-control-sm" 
                            name="to_date" 
                            value="{{ request('to_date') }}" 
                            required>
                  </div>

                  <button type="submit" class="btn btn-primary btn-sm w-100" title="Search"><i class="bi bi-search"></i></button>
                  <a href="{{ route('fdashboardn') }}" class="btn btn-secondary btn-sm w-100" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
              </form>


                <!-- Center Title -->
                <div class="position-absolute start-50 translate-middle-x text-center fw-bold fs-5 heading">
                    MONSOON SITREP - 2025
                </div>

                <!-- Empty div for spacing on right -->
                <div style="width:200px;"></div>
            </div>
          </div>

          <!-- Spacer so content isn't hidden -->
          <div style="margin-top:3%;"></div>


          <!-- Deceased & Injuries Section  -->
           @include('components.death-injuries')    
 
          @include('components.damage')    
          
          @include('components.road-bridge')
        
          @include('components.village')
          
          @include('components.rescue')
        
          @include('components.camp')  
        
          @include('components.flood-relief')  
          
          @include('components.area')  
          
          @include('components.inundate')
          
          @include('components.agriculture') 
          <!-- Modal For Show Image -->
          <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
              <div class="modal-dialog modal-xl">
                  <div class="modal-content map-modal">
                      <div class="modal-header map-modal-header">
                        <span>
                          <h5 class="modal-title"></h5>
                          <h5 class="model-date"></h5>
                        </span>
                      </div>
                      <div class="modal-body text-center map-body">
                          @include('components.map')
                          <!-- <img id="modalImage" src="" class="img-fluid" alt="Large image"> -->
                      </div>
                  </div>
              </div>
          </div>
        </div>
      </section>
    </div>
</body>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$('#imageModal').on('shown.bs.modal', function () {
    // notify parent when modal opens
    window.parent.postMessage('scrollToTop', '*');
});

</script>
</html>
