export const normalizeEmail=(value:string)=>value.trim().toLowerCase();
export const emailError=(value:string)=>{const email=normalizeEmail(value);return email.length>190||!/^\S+@[^\s@]+\.[^\s@]+$/.test(email)||email.split('@').length!==2?'Enter a valid email address.':'';};
const utf8Bytes=(value:string)=>Array.from(value).reduce((total,ch)=>{const n=ch.codePointAt(0)||0;return total+(n<=0x7f?1:n<=0x7ff?2:n<=0xffff?3:4);},0);
export const passwordError=(value:string)=>Array.from(value).length<12||utf8Bytes(value)>72?'Use at least 12 characters and no more than 72 UTF-8 bytes.':'';
export const codeError=(value:string)=>/^\d{6}$/.test(value)?'':'Enter the six-digit code.';
export const cleanCode=(value:string)=>value.replace(/\D/g,'').slice(0,6);
export const phoneError=(value:string)=>value.trim()&&(!/^\+?[\d\s()-]+$/.test(value.trim())||value.replace(/\D/g,'').length<7||value.replace(/\D/g,'').length>15)?'Enter a valid phone number, including country code.':'';
export const remaining=(deadline:number,now:number)=>Math.max(0,Math.ceil((deadline-now)/1000));
export const strength=(value:string)=>!value?'':value.length<12?'Too short':/[a-z]/.test(value)&&/[A-Z]/.test(value)&&/\d/.test(value)&&/[^a-zA-Z0-9]/.test(value)?'Strong mix':'Use a mix of letters, numbers and symbols';
