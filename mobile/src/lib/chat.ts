import { router } from 'expo-router';
import { api } from './api';
import { showAlert } from './sheet';

// Opens (or creates) the 1:1 conversation with a user. The API only allows it
// for friends or business owners — surface that instead of failing silently.
export async function openChat(uid: number) {
  try {
    const r = await api('conversation', {}, { uid });
    router.push(`/chat/${r.conv}`);
  } catch (e: any) {
    showAlert(
      'Can’t message yet',
      e?.status === 403
        ? 'Chats open once you’re connected — send a connect request first.'
        : e?.message || 'Could not open the chat. Try again.',
    );
  }
}
