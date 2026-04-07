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
    .map-card{
        background: #ffefc0;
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
        padding: 15px 60px;
        
        color: black;
        font-size: 3rem;
        font-weight: bold;
            background: linear-gradient(270deg, #a1ff94, #ff9c9c6e, #0096c157, #dcebff);
        background-size: 800% 800%;
        animation: bgGradientMove 6s ease infinite;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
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
        background: linear-gradient(135deg, #b0ebef,#cfb3fd);
        border-radius: 16px;
        color: #fff;
        box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .loss-icon img {
        width: 100px;
        font-size: 3rem;
        animation: pulse 2s infinite;
    }
    .loss-icon2 img {
        width: 500px;
        font-size: 3rem;
        animation: pulse 2s infinite;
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
        background: #fff7d2;
        font-weight: 700;
        font-size: 24px;
        color: black;
        padding: 6px 13px;
        border-radius: 9px;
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
    }


    .province-punjab td {
        background-color:#f3e9ff; /* Light Blue */
    }

    .province-sindh td {
        background-color: #eafe2d30; /* Light Green */
    }

    .province-balochistan td {
        background-color: #e1e4ff !important; /* Light Yellow */
    }


    .province-kp td {
        background-color: #fce4ec!important; /* Light Pink */
    }

    .province-ajk td {
        background-color: #ede7f6!important; /* Light Purple */
    }

    .province-gb td {
        background-color: #f3e5f5!important; /* Lilac */
    }

    .province-ict td {
        background-color: #f1f8e9!important; /* Pale Green */
    }
        
        tr.grand-total td {
        background: #bbd3ff;
    }


    hr{
        width: 322px;
        margin: 20px auto;
    }
</style>
  
</head>
<body>
    <!-- Deceased & Injuries Section  -->
    @include('components.death-injuries')    
    <hr>
    @include('components.damage')    
    <hr>
    @include('components.flood-relief')    
    <hr>
    @include('components.camp')    
    <hr>
    
</body>
</html>
