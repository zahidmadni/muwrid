function c(t,{name:s,type:e,parent:o=document.body}={}){document.dispatchEvent(new CustomEvent("success-toast",{detail:{message:t,name:s,type:e,parent:o,stack:!0}}))}export{c as s};
