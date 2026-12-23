/* global jQuery */
jQuery(function ($) {
    'use strict';
    const placeLabel = text => String(text ?? '').replace(/(?:Thành phố|TP\.?)\s+Hồ Chí Minh/giu, 'TP Hồ Chí Minh');
    const $booking = $('#portal-booking');
    // Mục đầu là mặc định, giống khi đổi tab ở trang chọn chuyến: không lọc loại ghế.
    const seatOptions = {
        flight: ['Tất cả hạng', 'Phổ thông', 'Phổ thông đặc biệt', 'Thương gia'],
        bus: ['Tất cả loại xe', 'Ghế ngồi', 'Giường nằm', 'Limousine'],
        train: ['Tất cả loại chỗ', 'Ghế mềm', 'Giường nằm khoang 4', 'Giường nằm khoang 6']
    };
    const searchLabels = {flight:'Tìm chuyến bay',bus:'Tìm xe khách',train:'Tìm tàu hỏa'};
    const cities = $booking.data('cities') || {flight:[],bus:[],train:[]};
    if ($booking.length) {
        
        const $from = $('#from'), $to = $('#to'), $depart = $('#depart'), $return = $('#return');
        function checkBooking() {
            const round = $booking.find('[name=trip]').val() === 'roundtrip';
            let error = '';
            $return.attr('min', $depart.val() || $depart.attr('min'));
            if ($from.val() === $to.val()) error = 'Điểm đi và điểm đến không được trùng nhau.';
            else if (!$from.val() || !$to.val() || !$depart.val()) error = 'Vui lòng chọn đầy đủ thông tin hành trình.';
            else if ($depart.val() < $depart.attr('min')) error = 'Ngày đi không được trước hôm nay.';
            else if (round && (!$return.val() || $return.val() < $depart.val())) error = 'Ngày về phải từ ngày đi trở đi.';
            $booking.find('.portal-form-error').first().text(error);
            $booking.find('.portal-find').prop('disabled', !!error);
            return !error;
        }
        function changeService(key) {
            if (!Object.hasOwn(seatOptions,key)) return;
            $booking.find('[name=service]').val(key);
            $booking.find('[data-service]').each(function () { $(this).attr('aria-pressed',String($(this).data('service') === key)); });
            $('#trip-label').text({flight:'Loại chuyến bay',bus:'Loại chuyến xe',train:'Loại chuyến tàu'}[key]);
            $('#seat-label').text({flight:'Hạng ghế',bus:'Loại xe',train:'Loại chỗ'}[key]);
            const previousSeat=$('#seat').val();
            $('#seat').empty(); seatOptions[key].forEach(s=>$('#seat').append(new Option(s,s)));
            if(seatOptions[key].includes(previousSeat)) $('#seat').val(previousSeat);
            [$from,$to].forEach(($select,index)=>{
                const previous=$select.val(); $select.empty(); cities[key].forEach(city=>$select.append(new Option(placeLabel(city),city)));
                $select.val(cities[key].includes(previous)?previous:cities[key][index]);
            });
            if($from.val()===$to.val()) $to.val(cities[key].find(city=>city!==$from.val())||null);
            $booking.find('.portal-find span').text(searchLabels[key]); checkBooking();
        }
        $booking.on('click','[data-service]',function(){if($(this).data('service')!==$booking.find('[name=service]').val()) chooseRoute($(this).data('service'));});
        $booking.on('click','[data-trip]',function(){
            const key=$(this).data('trip'), round=key==='roundtrip';
            $booking.find('[name=trip]').val(key);
            $booking.find('[data-trip]').each(function(){$(this).attr('aria-pressed',String($(this).data('trip')===key));});
            $return.prop('disabled',!round).prop('required',round); $booking.find('.portal-return').prop('hidden',!round);
            $booking.find('.portal-itinerary').toggleClass('is-roundtrip',round);
            if(round && (!$return.val() || $return.val()<$depart.val())) $return.val($depart.val());
            checkBooking();
        });
        $booking.on('click','.portal-swap',function(){const a=$from.val();$from.val($to.val());$to.val(a);checkBooking();});
        $booking.on('input change','input,select',function(){ if(this.id==='depart' && $return.val()<$depart.val()) $return.val('');checkBooking(); });
        $booking.on('submit',function(e){if(!checkBooking()) e.preventDefault();});
        const params = new URLSearchParams(location.search);
        const selected = params.get('destination');
        const saved = $booking.data('search') || {};
        const pairs = $booking.data('pairs') || {};
        const services = Object.keys(seatOptions);
        const key = [params.get('service'), saved.service, ...services].find(k =>
            services.includes(k) && (!selected || pairs[k]?.some(p=>p.destination===selected)))
            || services.find(k=>cities[k].includes(selected)) || 'flight';

        function chooseRoute(service, destination, restore) {
            changeService(service);
            const options = pairs[service] || [];
            const pair = destination ? options.find(p=>p.destination===destination) : options[0];
            const to = destination || (restore && saved.to) || pair?.destination;
            const from = (restore && saved.from) || pair?.origin;
            if(cities[service].includes(to)) $to.val(to);
            if(cities[service].includes(from)) $from.val(from);
            if($from.val()===$to.val()) $from.val(cities[service].find(city=>city!==to));
            checkBooking();
        }
        chooseRoute(key, selected, !selected && saved.service===key);
        if(saved.passengers)$('#passengers').val(saved.passengers);
        if(saved.depart&&saved.depart>=$depart.attr('min'))$depart.val(saved.depart);
        if(saved.return&&saved.return>=$depart.val())$return.val(saved.return);
        if(saved.trip==='roundtrip')$booking.find('[data-trip=roundtrip]').trigger('click');
        checkBooking();
        $(document).on('catalog:cities', function (_, next) { Object.assign(cities,next); changeService($booking.find('[name=service]').val()); });
    }
    $('[data-carousel]').each(function(){
        const $root=$(this), list=$root.find('.portal-scroll')[0];
        function refresh(){ $root.find('.portal-prev').prop('disabled',list.scrollLeft<2);$root.find('.portal-next').prop('disabled',list.scrollLeft+list.clientWidth>=list.scrollWidth-2); }
        $root.on('click','.portal-prev,.portal-next',function(){const amount=(list.firstElementChild?.getBoundingClientRect().width||list.clientWidth)+16;list.scrollBy({left:$(this).hasClass('portal-prev')?-amount:amount,behavior:'smooth'});});
        $(list).on('scroll',refresh); $(window).on('resize',refresh); refresh();
    });
    const $offers=$('#portal-offers');
    if($offers.length){
        let category='all';
        const $input=$('#offer-query'),$suggestions=$('#offer-suggestions'); let $cards=$offers.find('.portal-coupon');
        const normalize=s=>String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').trim();
        const inCategory=$card=>category==='all'||$card.data('category')===category;
        const matches=($card,q)=>normalize($card.text()).includes(normalize(q));
        function filter(q=''){
            let count=0;
            $cards.each(function(){const show=inCategory($(this))&&matches($(this),q);$(this).prop('hidden',!show);if(show)count++;});
            $offers.find('.portal-feature').each(function(){$(this).prop('hidden',category!=='all'&&$(this).data('category')!==category);});
            $('#offer-empty').prop('hidden',count!==0);
        }
        function pickCategory(key){category=['all','flight','bus','train'].includes(key)?key:'all';$offers.find('[data-filter]').each(function(){$(this).attr('aria-pressed',String($(this).data('filter')===category));});$suggestions.prop('hidden',true);filter($input.val());}
        $offers.on('click','[data-filter]',function(){$input.val('');pickCategory($(this).data('filter'));});
        $input.on('input',function(){const q=$(this).val();$suggestions.empty();if(!q.trim()){$suggestions.prop('hidden',true);filter();return;}
            $cards.each(function(){const $c=$(this);if(inCategory($c)&&matches($c,q))$suggestions.append($('<button>',{type:'button',text:$c.data('code')+' · '+$c.find('h3').text()}).attr('data-suggestion',$c.data('code')));});
            if(!$suggestions.children().length)$suggestions.append($('<p>').text('Không tìm thấy mã phù hợp.'));
            $suggestions.prop('hidden',false);
        }).on('keydown',function(e){if(e.key==='Escape')$suggestions.prop('hidden',true);});
        $suggestions.on('click','[data-suggestion]',function(){$input.val($(this).data('suggestion'));filter($input.val());$suggestions.prop('hidden',true);});
        $('#portal-offer-search').on('submit',function(e){e.preventDefault();filter($input.val());$suggestions.prop('hidden',true);});
        $(document).on('click',function(e){if(!$(e.target).closest('#portal-offer-search').length)$suggestions.prop('hidden',true);});
        // Bộ nhớ tạm chỉ giữ một mã, nên chỉ mã vừa chép được đánh dấu; mã nào cũng chép lại được.
        let copiedCode='',copiedTimer;
        function paintCopied(label){$('.portal-copy,.offer-popup-copy').each(function(){const mine=String($(this).attr('data-copy'))===copiedCode;$(this).toggleClass('is-copied',mine).text(mine?label:'Chép mã');});}
        window.offerCopied=function(code){copiedCode=String(code);clearTimeout(copiedTimer);paintCopied('Đã chép ✓');copiedTimer=setTimeout(()=>paintCopied('Chép lại'),2000);};
        $(document).on('catalog:updated',function(){if(copiedCode)paintCopied('Chép lại');});
        $offers.on('click','.portal-copy',async function(){const $btn=$(this),code=String($btn.data('copy'));try{
            if(navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(code);
            else {const $tmp=$('<textarea>').val(code).css({position:'fixed',left:'-9999px'}).appendTo('body');$tmp[0].select();const ok=document.execCommand('copy');$tmp.remove();if(!ok)throw new Error('copy');}
            window.offerCopied(code);$('#portal-copy-status').text('Đã chép mã '+code+'.');
        }catch(e){$('#portal-copy-status').text('Không chép được tự động. Mã: '+code);}});
        $offers.on('click','.portal-detail',function(){const $c=$cards.filter((_,el)=>$(el).data('code')===$(this).data('code'));$('#offer-dialog .portal-dialog-content').text($c.find('h3').text()+'\n'+$c.find('.portal-coupon-info p').text()+'\nMã: '+$c.data('code'));document.getElementById('offer-dialog').showModal();});
        $(document).on('catalog:updated', function () { $cards=$offers.find('.portal-coupon'); filter($input.val()); });
        pickCategory($offers.data('initial'));
    }
    const $explore=$('#portal-explore');
    if($explore.length){
        let allVisible=false, category='all';
        const $toggle = $explore.find('.portal-show-all');
        function filterExplore() {
            let count = 0;
            $explore.find('[data-category]').each(function () {
                const matches = category === 'all' || this.dataset.category.split(/\s+/).includes(category);
                if (this.matches('.portal-destination') && matches) count++;
                this.hidden = !matches || (this.matches('.portal-destination') && !allVisible && count > 4);
            });
            $toggle.prop('hidden', count <= 4).attr('aria-expanded', String(allVisible))
                .text(allVisible ? 'Thu gọn' : 'Xem tất cả điểm đến');
            $explore.find('.explore-empty').prop('hidden', count > 0 || !$explore.find('.portal-destination').length);
            $explore.find('.explore-guides').prop('hidden', !$explore.find('.portal-guide:not([hidden])').length);
        }
        $explore.on('click','[data-filter]',function(){
            category = this.dataset.filter;
            allVisible = false;
            $explore.find('[data-filter]').attr('aria-pressed','false');
            $(this).attr('aria-pressed','true');
            filterExplore();
        });
        $toggle.on('click', function(){ allVisible = !allVisible; filterExplore(); });
        $(document).on('catalog:updated',filterExplore);
        filterExplore();
        function openPreview(title,desc,destination){const $d=$('#explore-dialog');$d.find('h2').text(placeLabel(title));$d.find('.portal-dialog-content').text(placeLabel(desc));const url=new URL($d.find('.portal-plan').attr('href'),location.origin);if(destination)url.searchParams.set('destination',destination);else url.searchParams.delete('destination');$d.find('.portal-plan').attr('href',url.href);$d[0].showModal();}
        $(document).on('click','.portal-destination-detail',function(){openPreview($(this).data('destination'),$(this).data('desc'),$(this).data('destination'));});
        $('.portal-guide-detail').on('click',function(){openPreview($(this).data('title'),$(this).data('desc'),'');});
        const dest=$explore.data('destination');if(dest){const $button=$('.portal-destination-detail').filter((_,el)=>$(el).data('destination')===dest).first();if($button.length)$button.trigger('click');}
    }
});
