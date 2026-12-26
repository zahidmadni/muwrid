import"./vue.esm-bundler-CeAhnq55.js";import{a as h,r as j}from"./api-CVzQe9es.js";import{b as y,d as q,o as T,r as m,a as B}from"./runtime-dom.esm-bundler-VbUu4wz_.js";const k=[{key:"title_en",max:120,dir:"ltr"},{key:"title_ar",max:120,dir:"rtl"},{key:"text_en",max:240,dir:"ltr"},{key:"text_ar",max:240,dir:"rtl"},{key:"button_en",max:40,dir:"ltr"},{key:"button_ar",max:40,dir:"rtl"}],F={props:{banner:{type:Object,required:!0},labels:{type:Object,required:!0},icons:{type:Object,required:!0},errors:{type:Object,required:!0},saving:Boolean},emits:["save","close"],setup(l,{emit:n}){const v=m(),d=y({...Object.fromEntries(k.map(({key:e})=>[e,l.banner[e]??""])),link:l.banner.link??"",active:l.banner.active??!0}),i=y([{key:"image",size:"1600 × 400 px",required:!0,file:null,preview:l.banner.image_url??""},{key:"mobile_image",size:"800 × 400 px",required:!1,file:null,preview:l.banner.mobile_image_url??""}]),o=e=>{e.file&&URL.revokeObjectURL(e.preview)};function u(e,s){const[c]=s.target.files;s.target.value="",c&&(o(e),e.file=c,e.preview=URL.createObjectURL(c))}function b(e){o(e),e.file=null,e.preview=""}function g(){const e=new FormData;Object.entries(d).forEach(([s,c])=>e.append(s,s==="active"?Number(c):c)),i.forEach(s=>{s.file&&e.append(s.key,s.file)}),l.banner.mobile_image_url&&!i[1].preview&&e.append("remove_mobile_image","1"),n("save",e)}function f(){l.saving||n("close")}return q(()=>v.value.showModal()),T(()=>{i.forEach(o),v.value.close()}),{dialog:v,fields:d,images:i,textFields:k,choose:u,clear:b,submit:g,dismiss:f}},template:`
        <dialog ref="dialog" class="warehouse-form-dialog" data-dialog-manual-dismiss aria-labelledby="banner-form-title" @cancel.prevent="dismiss">
            <header class="dialog-heading">
                <h2 id="banner-form-title">{{ banner.id ? labels.edit_banner : labels.add }}</h2>
                <button type="button" class="icon-button" :aria-label="labels.close" :disabled="saving" @click="dismiss" v-html="icons.close"></button>
            </header>
            <form class="form-stack" :aria-busy="saving" @submit.prevent="submit">
                <p v-if="errors.form" class="text-danger" role="alert">{{ errors.form[0] }}</p>
                <div class="banner-images">
                    <div v-for="image in images" :key="image.key" class="banner-image" :class="'is-' + image.key">
                        <span class="banner-image-label">{{ labels[image.key] }} <span v-if="image.required" aria-hidden="true">*</span> <bdi dir="ltr">{{ image.size }}</bdi></span>
                        <label class="banner-image-picker" :class="{ 'has-image': image.preview }">
                            <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :aria-label="labels[image.key]" :disabled="saving" @change="choose(image, $event)">
                            <img v-if="image.preview" :src="image.preview" alt="">
                            <span class="banner-image-action"><span v-if="!image.preview" v-html="icons.image"></span>{{ image.preview ? labels.change_image : labels.choose_image }}</span>
                        </label>
                        <button v-if="!image.required && image.preview" type="button" class="text-link banner-image-remove" :disabled="saving" @click="clear(image)">{{ labels.remove_image }}</button>
                        <small v-if="errors[image.key]" class="text-danger" role="alert">{{ errors[image.key][0] }}</small>
                    </div>
                </div>
                <label>
                    <span>{{ labels.link }}</span>
                    <input v-model="fields.link" name="link" dir="ltr" maxlength="500" :placeholder="labels.link_placeholder">
                    <small v-if="errors.link" class="text-danger" role="alert">{{ errors.link[0] }}</small>
                </label>
                <div class="form-grid">
                    <label v-for="field in textFields" :key="field.key">
                        <span>{{ labels[field.key] }}</span>
                        <input v-model="fields[field.key]" :name="field.key" :maxlength="field.max" :dir="field.dir">
                        <small v-if="errors[field.key]" class="text-danger" role="alert">{{ errors[field.key][0] }}</small>
                    </label>
                </div>
                <label class="checkbox-label"><input v-model="fields.active" type="checkbox" name="active"> {{ labels.active }}</label>
                <div><button class="btn btn-primary" type="submit" :disabled="saving"><span v-html="icons.check"></span> {{ saving ? labels.saving : labels.save }}</button></div>
            </form>
        </dialog>
    `},L={components:{BannerForm:F},props:{config:{type:Object,required:!0}},setup({config:l}){const{labels:n,icons:v}=l,d=m(l.banners),i=m(null),o=m({}),u=m(""),b=m(!1),g=a=>a["title_"+l.locale]||n.untitled;async function f(a,r,t){if(b.value)return null;b.value=!0,u.value="";try{const p=await j(l.url+a,{csrfToken:l.csrf,...r});return d.value=p.data,document.dispatchEvent(new CustomEvent("success-toast",{detail:t})),null}catch(p){return p}finally{b.value=!1}}async function e(...a){const r=await f(...a);r&&(u.value=h(r,n))}function s(a={}){o.value={},u.value="",i.value=a}async function c(a){if(b.value)return;const{id:r}=i.value;o.value={},r&&a.append("_method","PUT");const t=await f(r?"/"+r:"",{method:"POST",body:a},n.saved);t?o.value=t.status===422&&Object.keys(t.errors).length?t.errors:{form:[h(t,n)]}:i.value=null}function x(a,r){const t=d.value.map(p=>p.id);[t[a],t[a+r]]=[t[a+r],t[a]],e("/order",{method:"PATCH",body:{order:t}},n.order_saved)}function E(a){e("/"+a.id+"/status",{method:"PATCH",body:{active:!a.active}},n.saved)}function O(a){window.confirm(n.confirm_delete)&&e("/"+a.id,{method:"DELETE"},n.deleted)}return{labels:n,icons:v,banners:d,editor:i,errors:o,actionError:u,busy:b,name:g,open:s,save:c,move:x,toggle:E,remove:O}},template:`
        <section class="panel" :aria-label="labels.title">
            <div class="warehouse-toolbar">
                <button class="btn btn-primary warehouse-create banner-add" type="button" @click="open()"><span class="warehouse-create-icon" aria-hidden="true" v-html="icons.plus"></span> {{ labels.add }}</button>
            </div>
            <p v-if="actionError" class="warehouse-message text-danger" role="alert">{{ actionError }}</p>
            <div class="table-wrap" :aria-busy="busy">
                <table class="warehouse-table banner-table">
                    <thead>
                        <tr>
                            <th scope="col" class="banner-column-order">{{ labels.order }}</th>
                            <th scope="col">{{ labels.banner }}</th>
                            <th scope="col" class="banner-column-link">{{ labels.link }}</th>
                            <th scope="col" class="banner-column-status">{{ labels.status }}</th>
                            <th scope="col" class="banner-column-actions">{{ labels.actions }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(banner, index) in banners" :key="banner.id">
                            <td>
                                <div class="banner-order">
                                    <button class="icon-button is-up" type="button" :aria-label="labels.move_up" :title="labels.move_up" :disabled="busy || index === 0" @click="move(index, -1)" v-html="icons.chevron"></button>
                                    <button class="icon-button is-down" type="button" :aria-label="labels.move_down" :title="labels.move_down" :disabled="busy || index === banners.length - 1" @click="move(index, 1)" v-html="icons.chevron"></button>
                                </div>
                            </td>
                            <th scope="row">
                                <div class="banner-summary">
                                    <img :src="banner.image_url" alt="" loading="lazy">
                                    <bdi class="warehouse-cell-value" :title="name(banner)">{{ name(banner) }}</bdi>
                                </div>
                            </th>
                            <td>
                                <a v-if="banner.link" class="text-link warehouse-cell-value banner-link" :href="banner.href" target="_blank" rel="noopener noreferrer" dir="ltr" :title="banner.link">{{ banner.link }}</a>
                                <template v-else>—</template>
                            </td>
                            <td>
                                <button class="warehouse-switch" type="button" role="switch" :aria-checked="banner.active"
                                    :aria-label="labels.status_for.replace(':name', () => name(banner))" :disabled="busy" @click="toggle(banner)"></button>
                            </td>
                            <td>
                                <div class="warehouse-actions">
                                    <button class="icon-button warehouse-edit" type="button" :aria-label="labels.edit" :title="labels.edit" :disabled="busy" @click="open(banner)" v-html="icons.pencil"></button>
                                    <button class="icon-button warehouse-delete" type="button" :aria-label="labels.delete" :title="labels.delete" :disabled="busy" @click="remove(banner)" v-html="icons.trash"></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!banners.length"><td colspan="5">{{ labels.empty }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <BannerForm v-if="editor" :banner="editor" :labels="labels" :icons="icons" :errors="errors" :saving="busy" @close="editor = null" @save="save" />
    `},w=document.getElementById("admin-marketplace-banners"),_=document.getElementById("admin-marketplace-banners-data");w&&_&&B(L,{config:JSON.parse(_.textContent)}).mount(w);
