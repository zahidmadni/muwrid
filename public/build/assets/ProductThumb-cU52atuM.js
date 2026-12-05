import{O as o}from"./OrderIcon-D5NFyBJY.js";import{w as r,a as s}from"./runtime-dom.esm-bundler-CR9juz1X.js";const l={props:["image"],components:{OrderIcon:o},setup(a){const e=s(!1);return r(()=>a.image,()=>{e.value=!1}),{failed:e}},template:`
        <span class="boc-thumb">
            <img v-if="image && !failed" :src="image" width="44" height="44" loading="lazy" alt="" @error="failed = true">
            <slot v-else><order-icon name="box" /></slot>
        </span>
    `};export{l as P};
