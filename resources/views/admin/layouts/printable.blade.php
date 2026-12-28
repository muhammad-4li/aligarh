<!DOCTYPE html>
<html>

  <head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title>@yield('title') Aligarh School Management System</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">

    <link href="{{ asset('src/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('src/font-awesome/css/font-awesome.css') }}" rel="stylesheet">

    <style>
      .expire  {
        background-image: url("{{ asset('img/expired-stamp.png') }}");

      }
    </style>
    
    {{-- jsbarcode --}}
    <script src="{{ asset('src/js/jsbarcode/jsbarcode.all.min.js') }}"></script>

    <script type="text/javascript">
        // Convert numbers to words
        // copyright 25th July 2006, by Stephen Chapman http://javascript.about.com
        // permission to use this Javascript on your web page is granted
        // provided that all of the code (including this copyright notice) is
        // used exactly as shown (you can change the numbering system if you wish)

        // American Numbering System
        var th = ['PKR only.','thousand','million', 'billion','trillion'];
        // uncomment this line for English Number System
        // var th = ['','thousand','million', 'milliard','billion'];

        var dg = ['zero','one','two','three','four', 'five','six','seven','eight','nine'];
        var tn = ['ten','eleven','twelve','thirteen', 'fourteen','fifteen','sixteen', 'seventeen','eighteen','nineteen'];
        var tw = ['twenty','thirty','forty','fifty', 'sixty','seventy','eighty','ninety'];
        function toWords(s){s = s.toString(); s = s.replace(/[\, ]/g,''); if (s != parseFloat(s)) return 'not a number'; var x = s.indexOf('.'); if (x == -1) x = s.length; if (x > 15) return 'too big'; var n = s.split(''); var str = ''; var sk = 0; for (var i=0; i < x; i++) {if ((x-i)%3==2) {if (n[i] == '1') {str += tn[Number(n[i+1])] + ' '; i++; sk=1;} else if (n[i]!=0) {str += tw[n[i]-2] + ' ';sk=1;}} else if (n[i]!=0) {str += dg[n[i]] +' '; if ((x-i)%3==0) str += 'hundred ';sk=1;} if ((x-i)%3==1) {if (sk) str += th[(x-i-1)/3] + ' ';sk=0;}} if (x != s.length) {var y = s.length; str += 'point '; for (var i=x+1; i<y; i++) str += dg[n[i]] +' ';} return str.replace(/\s+/g,' ');}

    </script>

    {{-- Tailwind CSS --}}
    <link href="{{ asset('css/tailwind.css') }}" rel="stylesheet">
    

    @include('admin.printable.partials.kit')

    @yield('head')



  </head>

<body class="@yield('body_class')">
  <nav class="pk-toolbar" data-print-toolbar aria-label="Print">
    <button type="button" class="pk-primary" onclick="window.print()">Print</button>
    <button type="button" onclick="window.close()">Close</button>
  </nav>
  <div id="app">
    @if(!isset($watermark) || $watermark !== false)
  	@if( tenancy()->tenant->system_info['general']['validity'] < now()->toDateString())
      <img src="{{ asset('img/expired-stamp.png') }}" style="opacity: 0.5; width: -webkit-fill-available; position: absolute" id="expired-stamp" >
    @else
    <img 
      src="{{ tenancy()->tenant->system_info['general']['logo'] 
              ? route('system-setting.logo') 
              : URL('/img/logo-1.png') }}" 
      alt="Watermark"
      id="watermark-logo"
      style="
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 70%;
        opacity: 0.1;
        pointer-events: none;
        ">
        {{-- /* allows interaction with content */ --}}
        {{-- /* z-index: 0; */ --}}
      {{-- <img src="{{ tenancy()->tenant->system_info['general']['logo'] ? route('system-setting.logo') : URL('/img/logo-1.png')}}" style="opacity: 0.3; width: -webkit-fill-available; position: absolute" id="watermark-logo" > --}}
    @endif
    @endif
  
    @yield('content')
    @hasSection('body_class')
    <footer class="pk-footer"><span>Printed {{ now()->format('d M Y, h:i A') }}@auth by {{ auth()->user()->name }}@endauth</span><span>Powered by <strong>HashManagement</strong></span></footer>
    @endif
  </div>

    <script src="{{ asset('src/js/jquery-2.1.1.js') }}"></script>
    <!-- jQuery UI -->
    <script src="{{ asset('src/js/plugins/jquery-ui/jquery-ui.min.js') }}"></script>

    @yield('script')


    <!-- Lodash version 4.17.10 -->
    <script src="{{ asset('src/lodash.min.js') }}"></script>

    @if(env('APP_DEBUG'))
        <!-- Vue dev version -->
        <script src="{{ asset('src/vue.js') }}"></script>
    @else
        <!-- Vue -->
        <script src="{{ asset('src/vue.min-2.5.15.js') }}"></script>
    @endif
    @yield('vue')

    <script src="{{ asset('src/js/bootstrap.min.js') }}"></script>

  	@if( tenancy()->tenant->system_info['general']['validity'] < now()->toDateString())
    <script>
      $( document ).ready(function() {
        const expiredStampsHeight = ($("#expired-stamp").height());
        const expiredStamps = Number(($("#app").height())/expiredStampsHeight).toFixed(0);
        for (i = 1; i < expiredStamps; i++) { 
          $("#app").prepend('<img src="{{ asset('img/expired-stamp.png') }}" style="opacity: 0.5; margin-top: '+(expiredStampsHeight * i)+'px; width: -webkit-fill-available; position: absolute">')
        }
      });
    </script>
    @endif

</body>
</html>
