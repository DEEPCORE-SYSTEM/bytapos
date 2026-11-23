<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Module ProductCatalogue</title>


        {!! module_frontend_vite('ProductCatalogue', 'Resources/assets/sass/app.scss') !!}

    </head>

    <body>
        @yield('content')


        {!! module_frontend_vite('ProductCatalogue', 'Resources/assets/js/productcatalogue.js') !!}
    </body>

</html>
