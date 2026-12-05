import{a as p}from"./runtime-dom.esm-bundler-CR9juz1X.js";const b={props:{title:{type:String,required:!0},closeLabel:{type:String,required:!0},applyLabel:{type:String,required:!0},resetLabel:String,activeCount:{type:Number,default:0}},emits:["open","apply","reset"],setup(u,{emit:o}){const t=p();function r(){o("open"),t.value.showModal()}function i(){t.value.close()}function a(){o("apply"),i()}function l(e){const{left:s,right:n,top:d,bottom:c}=t.value.getBoundingClientRect();(e.clientX<s||e.clientX>n||e.clientY<d||e.clientY>c)&&i()}return{dialog:t,open:r,close:i,apply:a,dismissBackdrop:l}},template:`
        <button class="btn btn-light dashboard-filter-trigger" type="button" aria-haspopup="dialog" @click="open">
            <svg class="icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
            {{ title }}
            <span v-if="activeCount" class="dashboard-filter-count">{{ activeCount }}</span>
        </button>
        <dialog ref="dialog" class="dashboard-filter-drawer" :aria-label="title" @click.self="dismissBackdrop">
            <form @submit.prevent="apply">
                <header class="dashboard-filter-heading">
                    <div class="dashboard-filter-title">
                        <span class="dashboard-filter-mark" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                stroke-linecap="round"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
                        </span>
                        <h2>{{ title }}</h2>
                    </div>
                    <button class="icon-button" type="button" :aria-label="closeLabel" @click="close">
                        <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="dashboard-filter-fields">
                    <slot />
                </div>
                <footer class="dashboard-filter-footer">
                    <button class="btn btn-primary dashboard-filter-apply" type="submit">{{ applyLabel }}</button>
                    <button v-if="resetLabel" class="btn btn-light" type="button" @click="$emit('reset')">{{ resetLabel }}</button>
                </footer>
            </form>
        </dialog>
    `};export{b as F};
