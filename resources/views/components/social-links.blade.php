{{-- the settings row can be missing, and an error page renders this footer with no
     controller to pass it: a null row must not take the page down with it --}}
<!-- social -->
<div class="col-md-4 col-md-push-8">

    <ul class="footer-social">
        @if(optional($sett)->facebook !== null)
            <li><a href="{{optional($sett)->facebook}}" target="_blank" class="facebook"><i class="fa fa-facebook"></i></a></li>
        @endif
        @if(optional($sett)->twitter !== null)
            <li><a href="{{optional($sett)->twitter}}" target="_blank" class="twitter"><i class="fa fa-twitter"></i></a></li>
        @endif
        @if(optional($sett)->instagram !== null)
            <li><a href="{{optional($sett)->instagram}}" target="_blank" class="instagram"><i class="fa fa-instagram"></i></a>
            </li>
        @endif
        @if(optional($sett)->youtube !== null)
            <li><a href="{{optional($sett)->youtube}}" target="_blank" class="youtube"><i class="fa fa-youtube"></i></a></li>

        @endif
        @if(optional($sett)->linkedin !== null)
            <li><a href="{{optional($sett)->linkedin}}" target="_blank" class="linkedin"><i class="fa fa-linkedin"></i></a></li>
        @endif
    </ul>
</div>
<!-- /social -->
