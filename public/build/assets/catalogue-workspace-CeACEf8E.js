import{c as r,r as i}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const p={props:["modelValue","options","label","copy"],emits:["update:modelValue","open"],setup(a,{emit:l}){const o=i(""),s=r(()=>{const e=o.value.trim().toLocaleLowerCase();return(a.options??[]).filter(t=>t.name.toLocaleLowerCase().includes(e)).slice(0,100)});function n(e){const t=a.modelValue??[];l("update:modelValue",t.includes(e)?t.filter(c=>c!==e):[...t,e])}return{search:o,matches:s,toggle:n}},template:`
        <details class="cw-multiselect" @toggle="$event.target.open && $emit('open')"
            @keydown.esc.stop="$event.currentTarget.open=false; $event.currentTarget.querySelector('summary').focus()"
            @focusout="!$event.currentTarget.contains($event.relatedTarget) && ($event.currentTarget.open=false)">
            <summary>{{ label }}<span v-if="modelValue?.length" class="cw-count">{{ modelValue.length }}</span><span aria-hidden="true">⌄</span></summary>
            <div class="cw-options">
                <input v-model="search" type="search" :placeholder="copy.search_options" :aria-label="label+' · '+copy.search_options">
                <div v-if="matches.length" class="cw-options-list">
                    <label v-for="item in matches" :key="item.id"><input type="checkbox" :checked="modelValue?.includes(item.id)" @change="toggle(item.id)"> {{ item.name }}</label>
                </div>
                <p v-else>{{ copy.no_options }}</p>
            </div>
        </details>
    `};export{p as C};
