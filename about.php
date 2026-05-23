<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <title>MLRS</title>

        <!-- Fonts -->
        <link href="https://fonts.bunny.net/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

        <style>
            body {
                font-family: 'Nunito', sans-serif;
            }
            .bg-hero {
                background-image: url("/images/hero_bg.jpg");
            }
        </style>
    </head>
    <body class="antialiased">

<?php include('components/header.php'); ?>
<section class="relative isolate overflow-hidden bg-white px-6 py-24 sm:py-32 lg:px-8">
  <div class="absolute inset-0 -z-10 bg-[radial-gradient(45rem_50rem_at_top,var(--color-indigo),white)] opacity-20"></div>
  <div class="absolute inset-y-0 right-1/2 -z-10 mr-16 w-[200%] origin-bottom-left skew-x-[-30deg] bg-white shadow-xl ring-1 shadow-indigo-600/10 ring-indigo-50 sm:mr-28 lg:mr-0 xl:mr-16 xl:origin-center"></div>
  <div class="mx-auto max-w-2xl lg:max-w-4xl">
    <img src="assets/logo.png" alt="" class="mx-auto h-12" />
    <figure class="mt-10">
      <blockquote class="text-center text-xl/8 font-semibold text-gray-900 sm:text-2xl/9">
        <p>"Our rice is not only food—it's a guarantee of quality, freshness, and nutrition for every household. From painstakingly picked grains to your table, we serve you the genuine flavor of heritage and the richness of nature in each serving. With each grain, we provide not only rice, but care, confidence, and satisfaction you can rely on daily."</p>
      </blockquote>
      <figcaption class="mt-10">
        <img src="assets/hero_bg.jpg" alt="" class="mx-auto size-10 rounded-full" />
        <div class="mt-4 flex items-center justify-center space-x-3 text-base">
          <div class="font-semibold text-gray-900">Mhel and Linda</div>
          <svg viewBox="0 0 2 2" width="3" height="3" aria-hidden="true" class="fill-gray-900">
            <circle r="1" cx="1" cy="1" />
          </svg>
          <div class="text-gray-600">Owner</div>
        </div>
      </figcaption>
    </figure>
  </div>
</section>

<div style="margin: 5%;">
  <div class="collapse collapse-plus bg-base-100 border border-base-300">
  <input type="radio" name="my-accordion-3"/>
  <div class="collapse-title font-semibold">What is this Mhel and linda Rice Store?</div>
  <div class="collapse-content text-sm">- imply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make </div>
</div>
<div class="collapse collapse-plus bg-base-100 border border-base-300">
  <input type="radio" name="my-accordion-3" />
  <div class="collapse-title font-semibold">How can I order?</div>
  <div class="collapse-content text-sm">- You may place your order by visiting our store directly, or by contacting us through our official phone number or Facebook page listed on our website. We will be glad to assist you with your inquiries and process your order promptly.</div>
</div>
<div class="collapse collapse-plus bg-base-100 border border-base-300">
  <input type="radio" name="my-accordion-3" />
  <div class="collapse-title font-semibold">Where is your store located?</div>
  <div class="collapse-content text-sm">- Our store, MLRS, is located in Binangonan, Rizal, specifically in Zamora, Barangay Libid. You may visit us at this address for any purchases or inquiries, and our staff will be happy to assist you.</div>
</div>
</div>
<?php include('components/footer.php'); ?>
    </body>
</html>
