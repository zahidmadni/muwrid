import"./vue.esm-bundler-CeAhnq55.js";import{r as b,d as B,o as O,c as m,b as S,a as R}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const G=7e3,N=6,P=50,v=280,X={props:{banners:{type:Array,required:!0},labels:{type:Object,required:!0}},setup({banners:i,labels:w}){const o=window.matchMedia("(prefers-reduced-motion: reduce)").matches,n=b(0),l=b(i.length>1&&!o),f=b(!1),h=m(()=>i.length>1),k=t=>w.show_banner.replace("{number}",t+1),u=t=>(t+i.length)%i.length;let c;const T=document.documentElement.dir==="rtl"?1:-1,e=S({phase:"idle",offset:0,side:0,width:0}),d=m(()=>e.phase==="idle"||!e.side?-1:u(n.value+(e.side===T?1:-1)));let a=null,p=!1,g;function s(){clearInterval(c),c=l.value?setInterval(()=>{!f.value&&!document.hidden&&e.phase==="idle"&&(n.value=u(n.value+1))},G):null}function I(t){e.phase==="idle"&&(n.value=u(t),s())}function M(){l.value=!l.value,s()}function D(t){!h.value||e.phase!=="idle"||!t.isPrimary||t.button!==0||!t.target.closest(".mh-slide")||(a={id:t.pointerId,x:t.clientX,y:t.clientY})}function A(t){if(t.pointerId!==a?.id)return;const r=t.clientX-a.x;if(e.phase==="idle"){if(Math.abs(r)<N||Math.abs(r)<Math.abs(t.clientY-a.y))return;t.currentTarget.setPointerCapture(a.id),e.width=t.currentTarget.clientWidth,e.phase="dragging"}e.offset=Math.max(-e.width,Math.min(e.width,r)),e.side=Math.sign(e.offset)}function E(t){if(t.pointerId!==a?.id||(a=null,e.phase!=="dragging"))return;p=!0,setTimeout(()=>{p=!1});const r=t.type==="pointerup"&&Math.abs(e.offset)>=P?d.value:n.value;e.phase="settling",e.offset=r===n.value?0:e.side*e.width,g=setTimeout(()=>{n.value=r,Object.assign(e,{phase:"idle",offset:0,side:0}),s()},o?0:v)}function C(t){p&&(t.preventDefault(),t.stopPropagation())}function _(t){return e.phase==="idle"||t!==n.value&&t!==d.value?void 0:{transform:`translateX(${t===n.value?e.offset:e.offset-e.side*e.width}px)`,transition:e.phase==="settling"&&!o?`transform ${v}ms ease-out`:"none"}}return B(s),O(()=>{clearInterval(c),clearTimeout(g)}),{current:n,playing:l,held:f,multiple:h,label:k,show:I,toggle:M,drag:e,neighbour:d,startDrag:D,moveDrag:A,endDrag:E,blockClick:C,slideStyle:_}},template:`
        <section class="mh-carousel" :class="{ 'has-arrows': multiple, 'is-dragging': drag.phase === 'dragging' }" :aria-label="labels.carousel" @mouseenter="held = true" @mouseleave="held = false"
            @focusin="held = true" @focusout="held = false" @pointerdown="startDrag" @pointermove="moveDrag"
            @pointerup="endDrag" @pointercancel="endDrag" @click.capture="blockClick" @dragstart.prevent>
            <component v-for="(banner, index) in banners" :key="banner.id" :is="banner.href ? 'a' : 'div'" class="mh-slide"
                :class="{ 'is-current': index === current, 'is-neighbour': index === neighbour, 'has-copy': banner.title || banner.button }" :style="slideStyle(index)"
                :href="banner.href || undefined" :target="banner.external ? '_blank' : undefined" :rel="banner.external ? 'noopener noreferrer' : undefined"
                :aria-label="banner.href && !banner.title && !banner.button ? label(index) : undefined"
                :inert="index !== current" draggable="false">
                <picture>
                    <source v-if="banner.mobileImage" media="(max-width: 650px)" :srcset="banner.mobileImage">
                    <img :src="banner.image" alt="" :loading="index ? 'lazy' : 'eager'" draggable="false">
                </picture>
                <span v-if="banner.title || banner.button" class="mh-copy">
                    <strong v-if="banner.title">{{ banner.title }}</strong>
                    <span v-if="banner.text" class="mh-text">{{ banner.text }}</span>
                    <span v-if="banner.button" class="mh-button">{{ banner.button }}</span>
                </span>
            </component>
            <template v-if="multiple">
                <button type="button" class="mh-arrow is-previous" :aria-label="labels.previous" :title="labels.previous" @click="show(current - 1)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                </button>
                <button type="button" class="mh-arrow is-next" :aria-label="labels.next" :title="labels.next" @click="show(current + 1)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </template>
            <div v-if="multiple" class="mh-controls">
                <button v-for="(banner, index) in banners" :key="banner.id" type="button" class="mh-dot" :aria-label="label(index)"
                    :aria-current="index === current ? 'true' : undefined" @click="show(index)"><span></span></button>
                <button type="button" class="mh-toggle" :class="{ 'is-playing': playing }" :aria-label="playing ? labels.pause : labels.play"
                    :title="playing ? labels.pause : labels.play" @click="toggle"><span aria-hidden="true"></span></button>
            </div>
        </section>
    `},x=document.getElementById("marketplace-hero"),y=document.getElementById("marketplace-hero-config");x&&y&&R(X,JSON.parse(y.textContent)).mount(x);
