<?php

declare(strict_types=1);

namespace Modules\Pixel\Services;

use Modules\Pixel\Data\PixelData;
use Modules\Pixel\Enums\PixelProvider;

final class PixelSnippetRenderer
{
    public function renderOne(PixelData $pixel): string
    {
        if (! $pixel->provider->isValidPixelId($pixel->pixelId)) {
            return '';
        }

        $id = e($pixel->pixelId);

        return match ($pixel->provider) {
            PixelProvider::Meta => "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{$id}');fbq('track','PageView');</script>",
            PixelProvider::GoogleAnalytics4 => "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$id}');</script>",
            PixelProvider::GoogleTagManager => "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$id}');</script>",
            PixelProvider::GoogleAds => "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$id}');</script>",
            PixelProvider::XTwitter => "<script>!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments);},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');twq('config','{$id}');</script>",
            PixelProvider::TikTok => "<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=['page','track','identify'];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.load=function(e){var i='https://analytics.tiktok.com/i18n/pixel/events.js';var s=d.createElement('script');s.async=!0;s.src=i+'?sdkid='+e+'&lib='+t;d.head.appendChild(s);};ttq.load('{$id}');ttq.page();}(window,document,'ttq');</script>",
            PixelProvider::LinkedIn => "<script>_linkedin_partner_id='{$id}';window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(_linkedin_partner_id);</script><script async src=\"https://snap.licdn.com/li.lms-analytics/insight.min.js\"></script>",
            PixelProvider::Pinterest => "<script>!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var n=window.pintrk;n.queue=[],n.version='3.0';var t=document.createElement('script');t.async=!0,t.src=e;var r=document.getElementsByTagName('script')[0];r.parentNode.insertBefore(t,r)}}('https://s.pinimg.com/ct/core.js');pintrk('load','{$id}');pintrk('page');</script>",
            PixelProvider::Snapchat => "<script>(function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function(){a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};a.queue=[];var s='script';var r=t.createElement(s);r.async=!0;r.src=n;var u=t.getElementsByTagName(s)[0];u.parentNode.insertBefore(r,u);})(window,document,'https://sc-static.net/scevent.min.js');snaptr('init','{$id}');snaptr('track','PAGE_VIEW');</script>",
            PixelProvider::Reddit => "<script>!function(w,d){if(!w.rdt){var p=w.rdt=function(){p.sendEvent?p.sendEvent.apply(p,arguments):p.callQueue.push(arguments)};p.callQueue=[];var t=d.createElement('script');t.src='https://www.redditstatic.com/ads/pixel.js',t.async=!0;d.head.appendChild(t);}}(window,document);rdt('init','{$id}');rdt('track','PageVisit');</script>",
            PixelProvider::Quora => "<script>!function(q,e,v,n,t,s){if(q.qp)return;n=q.qp=function(){n.qp?n.qp.apply(n,arguments):n.queue.push(arguments);};n.queue=[];t=document.createElement(e);t.async=!0;t.src=v;s=document.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s);}(window,'script','https://a.quora.com/qevents.js');qp('init','{$id}');qp('track','ViewContent');</script>",
            PixelProvider::BingUet => "<script>(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:'{$id}'};o.q=w[u],w[u]=new UET(o),w[u].push('pageLoad')},n=d.createElement(t),n.src=r,n.async=1,n.onload=n.onreadystatechange=function(){var s=this.readyState;s&&s!=='loaded'&&s!=='complete'||(f(),n.onload=n.onreadystatechange=null)},i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})(window,document,'script','https://bat.bing.com/bat.js','uetq');</script>",
            PixelProvider::MicrosoftClarity => "<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','{$id}');</script>",
            PixelProvider::AdRoll => "<script>adroll_adv_id='{$id}';adroll_version='2.0';(function(w,d,e,o,a){w.__adroll_loaded=true;w.adroll=w.adroll||[];var s=d.createElement('script');s.async=true;s.src='https://s.adroll.com/j/roundtrip.js';d.head.appendChild(s);})(window,document);</script>",
            PixelProvider::Taboola => "<script>window._tfa=window._tfa||[];window._tfa.push({notify:'event',name:'page_view',id:{$id}});!function(t,f,a,x){if(!document.getElementById(x)){t.async=1;t.src=a;t.id=x;f.parentNode.insertBefore(t,f);}}(document.createElement('script'),document.getElementsByTagName('script')[0],'https://cdn.taboola.com/libtrc/unip/{$id}/tfa.js','tb_tfa_script');</script>",
            PixelProvider::Outbrain => "<script>!function(_window,_document){var OB_ADV_ID='{$id}';var api=_window.obApi=function(){api.dispatch?api.dispatch.apply(api,arguments):api.queue.push(arguments);};api.version='1.1';api.loaded=true;api.queue=[];var tag=_document.createElement('script');tag.async=true;tag.src='https://amplify.outbrain.com/cp/obtp.js';_document.head.appendChild(tag);}(window,document);obApi('track','PAGE_VIEW');</script>",
        };
    }

    /**
     * @param  list<PixelData>  $pixels
     */
    public function renderAll(array $pixels): string
    {
        $parts = array_filter(array_map(
            fn (PixelData $pixel): string => $this->renderOne($pixel),
            $pixels,
        ));

        return implode("\n", $parts);
    }
}
