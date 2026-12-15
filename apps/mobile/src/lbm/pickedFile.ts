import * as FS from 'expo-file-system/legacy';
import {File} from 'expo-file-system';
import * as DocumentPicker from 'expo-document-picker';
import {Alert,Linking,Platform} from 'react-native';
import * as ImagePicker from 'expo-image-picker';
export type PickedAsset={uri:string;name:string;size?:number;mimeType?:string};
const alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
function encode(bytes:Uint8Array){let out='';for(let i=0;i<bytes.length;i+=3){const a=bytes[i],b=bytes[i+1]??0,c=bytes[i+2]??0;out+=alphabet[a>>2]+alphabet[((a&3)<<4)|(b>>4)]+(i+1<bytes.length?alphabet[((b&15)<<2)|(c>>6)]:'=')+(i+2<bytes.length?alphabet[c&63]:'=');}return out;}
function validate(data:string,max:number){if(!data||data.length%4!==0||!/^[A-Za-z0-9+/]+={0,2}$/.test(data))throw Error('Invalid or empty file.');const bytes=data.length/4*3-(data.endsWith('==')?2:data.endsWith('=')?1:0);if(bytes<=0||bytes>max)throw Error('File exceeds the allowed size.');return data;}
function check(asset:PickedAsset,max:number){if(typeof asset.size==='number'&&asset.size>max)throw Error('File exceeds the allowed size.');if(!/^(file|content):\/\//i.test(asset.uri))throw Error('Unsupported selected file location.');}
function tempUri(name:string){if(!FS.cacheDirectory)throw Error('App cache is unavailable.');return FS.cacheDirectory+'lbm-pick-'+Date.now()+'-'+Math.random().toString(36).slice(2)+(name.match(/\.[a-zA-Z0-9]{1,8}$/)?.[0]||'');}
async function remove(uri:string){try{await FS.deleteAsync(uri,{idempotent:true});}catch{}}
async function readSelectedBlob(uri:string,max:number):Promise<string>{return new Promise((resolve,reject)=>{const xhr=new XMLHttpRequest();xhr.open('GET',uri,true);xhr.responseType='blob';xhr.timeout=20000;xhr.onerror=()=>reject(Error('Selected file URI could not be read.'));xhr.ontimeout=()=>reject(Error('File read timed out.'));xhr.onload=()=>{const blob=xhr.response as Blob|null;if(!blob||!blob.size||blob.size>max){reject(Error(blob&&blob.size>max?'File exceeds the allowed size.':'Empty selected file.'));return;}const reader=new FileReader();reader.onerror=()=>reject(Error('File read failed.'));reader.onload=()=>{const value=reader.result;if(typeof value!=='string'||!value.includes(',')){reject(Error('Invalid selected file.'));return;}resolve(value.slice(value.indexOf(',')+1));};reader.readAsDataURL(blob);};xhr.send();});}
async function readers(uri:string,max:number,attempts:string[]){const methods:[string,()=>Promise<string>][]=[['native-base64',()=>new File(uri).base64()],['native-bytes',async()=>{const bytes=await new File(uri).bytes();if(bytes.length>max)throw Error('File exceeds the allowed size.');return encode(bytes);}],['legacy-base64',()=>FS.readAsStringAsync(uri,{encoding:FS.EncodingType.Base64})],['selected-uri-blob',()=>readSelectedBlob(uri,max)]];for(const [name,read] of methods){try{return validate(await read(),max);}catch(e){if(e instanceof Error&&e.message==='File exceeds the allowed size.')throw e;attempts.push(name);}}return null;}
export async function pickedBase64(asset:PickedAsset,max:number){check(asset,max);const attempts:string[]=[];const direct=await readers(asset.uri,max,attempts);if(direct)return direct;const uri=tempUri(asset.name);try{try{await FS.copyAsync({from:asset.uri,to:uri});}catch{attempts.push('legacy-copy');try{await new File(asset.uri).copy(new File(uri));}catch{attempts.push('native-copy');}}const data=await readers(uri,max,attempts);if(data)return data;}finally{await remove(uri);}throw Error('Cannot read selected '+(asset.uri.startsWith('content:')?'content':'cache')+' file ('+attempts.join(', ')+'). Try another file provider.');}
export async function cachePicked(asset:PickedAsset,max:number){const data=await pickedBase64(asset,max);const uri=tempUri(asset.name);try{await FS.writeAsStringAsync(uri,data,{encoding:FS.EncodingType.Base64});return {uri,dispose:()=>remove(uri)};}catch(e){await remove(uri);throw e;}}

// Use the SDK's native system picker as an explicit alternate provider, not a permission bypass.
async function pickDocument(types:string[],max:number){if(Platform.OS==='android'&&typeof File.pickFileAsync==='function'){try{const selected=await File.pickFileAsync({mimeTypes:types,multipleFiles:false});if(selected.canceled)return null;const file=selected.result;try{return {name:file.name,mime:file.type||undefined,data:await pickedBase64({uri:file.uri,name:file.name,mimeType:file.type||undefined},max)};}catch(e){if(e instanceof Error&&e.message==='File exceeds the allowed size.')throw e;}}catch(e){if(e instanceof Error&&e.message==='File exceeds the allowed size.')throw e;}}const result=await DocumentPicker.getDocumentAsync({type:types,copyToCacheDirectory:Platform.OS!=='android',multiple:false});if(result.canceled)return null;const item=result.assets[0];try{return {name:item.name,mime:item.mimeType,data:await pickedBase64(item,max)};}catch(error){if(!(error instanceof Error)||!error.message.startsWith('Cannot read selected')||typeof File.pickFileAsync!=='function')throw error;const again=await new Promise<boolean>(resolve=>Alert.alert('Selected file could not be read','Try the alternate file picker. For photos, use Gallery or Camera.',[{text:'Cancel',style:'cancel',onPress:()=>resolve(false)},{text:'Choose again',onPress:()=>resolve(true)}],{cancelable:true,onDismiss:()=>resolve(false)}));if(!again)return null;const picked=await File.pickFileAsync({mimeTypes:types,multipleFiles:false});if(picked.canceled)return null;const file=picked.result;const asset={uri:file.uri,name:file.name,mimeType:file.type||undefined};return {name:asset.name,mime:asset.mimeType,data:await pickedBase64(asset,max)};}}

// ImagePicker returns image data directly, avoiding a second read of an Android cache URI.
export type Source='camera'|'gallery'|'files';
function imageMime(data:string):string{
 if(data.startsWith('/9j/'))return 'image/jpeg';
 if(data.startsWith('iVBORw0KGgo'))return 'image/png';
 // RIFF ... WEBP, independent of file extension or picker metadata.
 const a='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';let n=0,bits=0;const bytes:number[]=[];
 for(const ch of data.slice(0,16)){const v=a.indexOf(ch);if(v<0)break;n=(n<<6)|v;bits+=6;if(bits>=8){bits-=8;bytes.push((n>>bits)&255);}}
 if(String.fromCharCode(...bytes.slice(0,4))==='RIFF'&&String.fromCharCode(...bytes.slice(8,12))==='WEBP')return 'image/webp';
 throw Error('Choose a JPEG, PNG or WebP image.');
}
async function pickImage(source:'camera'|'gallery',max:number){
 if(source==='camera'){
  let permission=await ImagePicker.getCameraPermissionsAsync();
  if(!permission.granted&&permission.canAskAgain)permission=await ImagePicker.requestCameraPermissionsAsync();
  if(!permission.granted){Alert.alert('Camera permission','Allow camera access in Android settings to take a photo.',[{text:'Cancel',style:'cancel'},{text:'Open settings',onPress:()=>void Linking.openSettings().catch(()=>{})}]);return null;}
 }
 // The Android system photo picker grants access to selected photos, without all-files permission.
 const options:ImagePicker.ImagePickerOptions={mediaTypes:['images'],allowsEditing:false,allowsMultipleSelection:false,quality:0.72,base64:true,exif:false};
 const result=source==='camera'?await ImagePicker.launchCameraAsync(options):await ImagePicker.launchImageLibraryAsync(options);
 if(result.canceled)return null;
 const asset=result.assets[0];if(!asset?.base64)throw Error('The photo picker did not return image data. Select a locally available photo or take a new photo.');
 const data=validate(asset.base64,max),mime=imageMime(data),extension=mime==='image/png'?'png':mime==='image/webp'?'webp':'jpg';
 return {name:(asset.fileName||'Photo').replace(/\.[^.]+$/,'')+'.'+extension,mime,data};
}
export async function pickChatFile(types:string[],max:number,source:Source='files'){
 const images=types.some(t=>t.startsWith('image/')),documents=types.includes('application/pdf');
 if(source!=='files'&&!images)return null;if(source==='files'&&!images&&!documents)return null;
 if(source==='camera'||source==='gallery'){const item=await pickImage(source,max);if(item&&!types.includes(item.mime))throw Error('This image type is not allowed in this group.');return item;}
 const item=await pickDocument(types,max);if(!item)return null;const mime=item.data.startsWith('JVBERi0')?'application/pdf':imageMime(item.data);if(!types.includes(mime))throw Error('This file type is not allowed in this group.');return {...item,mime};
}
