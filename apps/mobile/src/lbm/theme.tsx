import React, {createContext, useContext, useEffect, useRef, useState} from 'react';
import {Platform,useColorScheme} from 'react-native';
import * as SecureStore from 'expo-secure-store';
export const gold = ['#D2B477','#E3CC99','#CFB17A'] as const;
const light={bg:'#F6F3ED',card:'#FFFFFF',text:'#19171B',muted:'#706B64',border:'#E6DFD4',accent:'#80591B',nav:'#FFFCF8',selected:'#F2E8D2',hero:'#19171C'};
const dark={bg:'#121116',card:'#201E25',text:'#F8F5EF',muted:'#B7B0A8',border:'#38343D',accent:'#E4C581',nav:'#1B1920',selected:'#3C3426',hero:'#211D24'};
type Mode='light'|'dark'|'system';
const Context=createContext({colors:light,mode:'light' as Mode,setMode:(_m:Mode)=>{},isDark:false});
const key='lbm.appearance.v1';
export function ThemeProvider({children}:{children:React.ReactNode}){const system=useColorScheme();const [mode,update]=useState<Mode>('light');const changed=useRef(false);const pending=useRef(Promise.resolve());useEffect(()=>{let alive=true;if(Platform.OS!=='web')void SecureStore.getItemAsync(key).then(v=>{if(alive&&!changed.current&&(v==='light'||v==='dark'||v==='system'))update(v);}).catch(()=>{});return()=>{alive=false}},[]);const setMode=(m:Mode)=>{changed.current=true;update(m);if(Platform.OS!=='web')pending.current=pending.current.catch(()=>{}).then(()=>SecureStore.setItemAsync(key,m)).catch(()=>{});};const isDark=mode==='dark'||(mode==='system'&&system==='dark');return <Context.Provider value={{colors:isDark?dark:light,mode,setMode,isDark}}>{children}</Context.Provider>}

export const useTheme=()=>useContext(Context);
