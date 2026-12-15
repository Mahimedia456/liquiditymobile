import { Platform } from 'react-native';
import { isRunningInExpoGo } from 'expo';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';

export const LBM_ALERT_CHANNEL = 'lbm-alerts';

// Call from an authenticated user's explicit opt-in flow, not during import.
// A native Android build is required. Never log or persist the raw token here.
export async function getLbmAndroidFcmToken(): Promise<string | null> {
  if (Platform.OS !== 'android' || isRunningInExpoGo() || !Device.isDevice) return null;
  await Notifications.setNotificationChannelAsync(LBM_ALERT_CHANNEL, {
    name: 'Liquidity by Murshid alerts',
    importance: Notifications.AndroidImportance.HIGH,
    sound: 'default',
    lockscreenVisibility: Notifications.AndroidNotificationVisibility.PRIVATE,
  });
  let permission = await Notifications.getPermissionsAsync();
  if (!permission.granted && permission.canAskAgain) {
    permission = await Notifications.requestPermissionsAsync();
  }
  if (!permission.granted) return null;
  const token = await Notifications.getDevicePushTokenAsync();
  return token.type === 'android' && typeof token.data === 'string' ? token.data : null;
}

// Register only while a current authenticated session owns the device; remove on logout.
export function watchLbmAndroidFcmToken(onToken: (token: string) => void): () => void {
  if (Platform.OS !== 'android' || isRunningInExpoGo()) return () => {};
  const sub = Notifications.addPushTokenListener(token => {
    if (token.type === 'android' && typeof token.data === 'string') onToken(token.data);
  });
  return () => sub.remove();
}
