import React, { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text } from 'react-native';
import { router } from 'expo-router';
import { api } from '../lib/api';
import { showAlert } from '../lib/sheet';
import { Btn, Input, Screen } from '../components/ui';
import { C, serifBlack } from '../lib/theme';

export default function Feedback() {
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);

  const send = async () => {
    if (busy) return;
    setBusy(true);
    try {
      await api('feedback', {}, { message });
      setDone(true);
    } catch (e: any) {
      showAlert('Oops', e?.message || 'Could not send — try again.');
    } finally { setBusy(false); }
  };

  return (
    <Screen pad={false} bottom>
      <ScrollView contentContainerStyle={{ padding: 16 }} keyboardShouldPersistTaps="handled">
        <Pressable onPress={() => router.back()}><Text style={s.back}>‹ Back</Text></Pressable>
        <Text style={s.h}>Send feedback</Text>
        {done ? (
          <>
            <Text style={s.meta}>Asante — your note is in. We read every one.</Text>
            <Btn label="Done" onPress={() => router.back()} />
          </>
        ) : (
          <>
            <Text style={s.meta}>
              What&apos;s working, what&apos;s broken, what you wish Nipange did — tell us straight.
            </Text>
            <Input
              value={message}
              onChangeText={setMessage}
              placeholder="e.g. The message button on profiles didn't open my chat…"
              multiline
              maxLength={4000}
              style={s.input}
            />
            <Btn label={busy ? 'Sending…' : 'Send feedback'} onPress={send} disabled={busy || !message.trim()} />
          </>
        )}
      </ScrollView>
    </Screen>
  );
}

const s = StyleSheet.create({
  back: { color: C.green, fontWeight: '600', marginBottom: 10 },
  h: { fontFamily: serifBlack, fontSize: 30, color: C.ink, marginBottom: 10 },
  meta: { color: C.soft, fontSize: 14, lineHeight: 20, marginBottom: 16 },
  input: { minHeight: 140, textAlignVertical: 'top', paddingTop: 12, marginBottom: 14 },
});
