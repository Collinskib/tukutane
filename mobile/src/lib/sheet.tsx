import React, { useEffect, useState } from 'react';
import { Animated, Modal, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { C, serif } from './theme';

// Nipange-styled replacement for Alert.alert — a bottom sheet in the app's
// design language (cream card, pill options) instead of the platform dialog.
// Call sites keep the Alert signature: showAlert(title, msg?, buttons?).

export type SheetBtn = { text: string; style?: 'cancel' | 'destructive' | 'default'; onPress?: () => void };
type Req = { title: string; msg?: string; btns: SheetBtn[] };

let open: ((r: Req) => void) | null = null;

export function showAlert(title: string, msg?: string, btns?: SheetBtn[]): void {
  open?.({ title, msg, btns: btns?.length ? btns : [{ text: 'OK' }] });
}

export function SheetHost() {
  const [req, setReq] = useState<Req | null>(null);
  const insets = useSafeAreaInsets();
  const slide = useState(() => new Animated.Value(0))[0];

  useEffect(() => { open = (r) => { setReq(r); slide.setValue(0); Animated.spring(slide, { toValue: 1, useNativeDriver: true, damping: 22, stiffness: 260 }).start(); };
    return () => { open = null; };
  }, [slide]);

  const close = () => setReq(null);
  const pick = (b: SheetBtn) => { close(); b.onPress?.(); };

  const cancel = req?.btns.find((b) => b.style === 'cancel');
  const opts = req?.btns.filter((b) => b.style !== 'cancel') ?? [];

  return (
    <Modal visible={!!req} transparent animationType="fade" onRequestClose={close} statusBarTranslucent>
      <Pressable style={s.scrim} onPress={close}>
        <Pressable onPress={(e) => e.stopPropagation()} style={{ width: '100%' }}>
          <Animated.View style={[s.sheet, { paddingBottom: Math.max(insets.bottom, 10) + 12, transform: [{ translateY: slide.interpolate({ inputRange: [0, 1], outputRange: [320, 0] }) }] }]}>
            <View style={s.grab} />
            {!!req?.title && <Text style={s.title}>{req.title}</Text>}
            {!!req?.msg && <Text style={s.msg}>{req.msg}</Text>}
            <View style={s.card}>
              {opts.map((b, i) => (
                <Pressable key={i} onPress={() => pick(b)}
                  style={({ pressed }) => [s.opt, i > 0 && s.optBorder, pressed && { backgroundColor: '#f3f0e6' }]}>
                  <Text style={[s.optTxt, b.style === 'destructive' && { color: C.warn }]}>{b.text}</Text>
                </Pressable>
              ))}
            </View>
            <Pressable onPress={() => (cancel ? pick(cancel) : close())}
              style={({ pressed }) => [s.cancel, pressed && { opacity: 0.85 }]}>
              <Text style={s.cancelTxt}>{cancel?.text ?? 'Cancel'}</Text>
            </Pressable>
          </Animated.View>
        </Pressable>
      </Pressable>
    </Modal>
  );
}

const s = StyleSheet.create({
  scrim: { flex: 1, backgroundColor: 'rgba(22,42,33,0.42)', justifyContent: 'flex-end' },
  sheet: { paddingHorizontal: 14 },
  grab: { width: 40, height: 4, borderRadius: 4, backgroundColor: 'rgba(255,255,255,0.5)', alignSelf: 'center', marginBottom: 10 },
  title: { fontFamily: serif, fontSize: 21, color: '#fff', textAlign: 'center', marginBottom: 4 },
  msg: { color: 'rgba(255,255,255,0.85)', fontSize: 14, textAlign: 'center', marginBottom: 8, paddingHorizontal: 16 },
  card: { backgroundColor: C.card, borderRadius: 20, overflow: 'hidden', marginTop: 8 },
  opt: { paddingVertical: 15, paddingHorizontal: 18, alignItems: 'center' },
  optBorder: { borderTopWidth: 1, borderTopColor: C.line },
  optTxt: { color: C.ink, fontSize: 16, fontWeight: '600' },
  cancel: { backgroundColor: C.card, borderRadius: 99, paddingVertical: 14, alignItems: 'center', marginTop: 10 },
  cancelTxt: { color: C.green, fontSize: 16, fontWeight: '700' },
});
