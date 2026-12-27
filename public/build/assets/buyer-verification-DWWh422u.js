import"./vue.esm-bundler-CeAhnq55.js";import{r as o,d as q,o as z,c as b,n as m,a as G}from"./runtime-dom.esm-bundler-VbUu4wz_.js";function S(r){return r.replace(/[٠-٩]/g,n=>String(n.charCodeAt(0)-1632)).replace(/[۰-۹]/g,n=>String(n.charCodeAt(0)-1776)).replace(/[^0-9]/g,"")}const K=3e4,P={props:{config:{type:Object,required:!0}},setup({config:r}){const{labels:n}=r,s=o(Array(6).fill("")),y=o([]),i=o(r.state),l=o(r.message??r.state.lockMessage??""),p=o(""),c=o(""),d=o(Date.now()),g=o(d.value+i.value.expiresIn*1e3),w=o(d.value+i.value.resendIn*1e3),k=new Intl.NumberFormat(r.locale,{minimumIntegerDigits:2,useGrouping:!1}),B=new Intl.NumberFormat(r.locale),h=e=>Math.max(0,Math.ceil((e-d.value)/1e3)),v=b(()=>h(g.value)),I=b(()=>h(w.value)),N=e=>k.format(Math.floor(e/60))+":"+k.format(e%60),C=b(()=>s.value.every(e=>e.length===1));let x;function f(e,t=!1){const a=y.value[e];a?.focus({preventScroll:t}),a?.select()}function A(e,t){const a=S(t);if(!a){s.value[e]="";return}const u=a.length>=6?0:e,M=a.slice(0,6-u);for(const[J,L]of[...M].entries())s.value[u+J]=L;l.value="",m(()=>f(Math.min(u+M.length,5)))}function j(e,t){const a=e.target.value;A(t,a),e.target.value=s.value[t]}function _(e,t){e.preventDefault();const a=e.clipboardData?.getData("text")??"";S(a)&&A(t,a)}function $(e,t){e.key==="Backspace"&&!s.value[t]&&t>0?(e.preventDefault(),s.value[t-1]="",m(()=>f(t-1))):(e.key==="ArrowLeft"||e.key==="ArrowRight")&&(e.preventDefault(),f(Math.max(0,Math.min(5,t+(e.key==="ArrowLeft"?-1:1)))))}function F(e){e&&(i.value=e,d.value=Date.now(),g.value=d.value+e.expiresIn*1e3,w.value=d.value+e.resendIn*1e3)}async function T(e,t){const a=await fetch(e,{method:"POST",credentials:"same-origin",headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":r.csrf},body:JSON.stringify(t),signal:AbortSignal.timeout(K)});if(a.status===401||a.status===419)throw new Error(n.session_expired);const u=await a.json();if(F(u.state),!a.ok)throw new Error(Object.values(u.errors??{}).flat()[0]||u.message||n.network);return u}function E(e){return e.name==="TimeoutError"?n.timeout:e instanceof SyntaxError||e instanceof TypeError?n.network:e.message}async function R(){if(c.value||i.value.locked||!v.value)return;if(!C.value){l.value=n.incomplete,f(s.value.indexOf(""));return}c.value="verify",l.value="",p.value="";let e=!1;try{const t=await T(r.verify,{otp:s.value.join("")});p.value=n.verified_ui,e=!0,window.location.assign(t.redirect)}catch(t){l.value=E(t),s.value=Array(6).fill("")}finally{e||(c.value="",!i.value.locked&&v.value&&m(()=>f(0)))}}async function U(){if(c.value||I.value)return;c.value="resend",l.value="",p.value="";let e=!1;try{const t=await T(r.resend,{});if(t.redirect){e=!0,window.location.assign(t.redirect);return}l.value=i.value.lockMessage??"",p.value=t.message,s.value=Array(6).fill("")}catch(t){l.value=E(t)}finally{e||(c.value="",!l.value&&!i.value.locked&&m(()=>f(0)))}}return q(()=>{v.value&&!i.value.locked&&f(0,!0),x=window.setInterval(()=>{d.value=Date.now()},250)}),z(()=>window.clearInterval(x)),{labels:n,state:i,inputs:y,digits:s,error:l,feedback:p,busy:c,expiresIn:v,resendIn:I,digitNumber:B,formatTime:N,input:j,paste:_,keys:$,submit:R,resend:U}},template:`
        <form class="mawrid-auth-form buyer-otp-form" @submit.prevent="submit">
            <fieldset>
                <legend>{{ labels.code }}</legend>
                <div class="buyer-otp-digits" dir="ltr">
                    <input v-for="(digit,index) in digits" :key="index" :ref="element => inputs[index] = element" :value="digit"
                        type="text" inputmode="numeric" :autocomplete="index === 0 ? 'one-time-code' : 'off'" maxlength="6"
                        :aria-label="labels.digit.replace(':number',digitNumber.format(index+1))" :aria-invalid="error ? 'true' : undefined"
                        :aria-describedby="error ? 'buyer-otp-error' : 'buyer-otp-time'" :disabled="Boolean(busy) || state.locked || !expiresIn"
                        @input="input($event,index)" @paste="paste($event,index)" @keydown="keys($event,index)" @focus="$event.target.select()">
                </div>
            </fieldset>
            <p id="buyer-otp-time" class="buyer-otp-time">{{ expiresIn ? labels.expires_in.replace(':time',formatTime(expiresIn)) : labels.expired }}</p>
            <p v-if="error" id="buyer-otp-error" class="buyer-otp-error" role="alert">{{ error }}</p>
            <p v-if="feedback" class="buyer-otp-feedback" role="status">{{ feedback }}</p>
            <button type="submit" class="mawrid-auth-submit" :disabled="Boolean(busy) || state.locked || !expiresIn">
                {{ busy==='verify' ? labels.verifying : labels.continue }} <span aria-hidden="true" class="buyer-otp-arrow">→</span>
            </button>
        </form>

        <div class="buyer-otp-resend">
            <span>{{ labels.no_code }}</span>
            <button type="button" :disabled="Boolean(busy) || resendIn>0" @click="resend">
                {{ busy==='resend' ? labels.sending : resendIn ? labels.resend_in.replace(':time',formatTime(resendIn)) : labels.resend }}
            </button>
        </div>

        <aside v-if="state.localCode && expiresIn" class="buyer-otp-local">
            <span>{{ labels.local }}</span><bdi>{{ state.localCode }}</bdi>
        </aside>
    `},D=document.getElementById("buyer-verification"),O=document.getElementById("buyer-verification-config");D&&O&&G(P,{config:JSON.parse(O.textContent)}).mount(D);
