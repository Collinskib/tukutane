import React, { useRef, useState } from 'react';
import { Image, Pressable, StyleSheet, Text, View, ViewStyle } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { C, serif } from '../lib/theme';
import { imgUrl } from '../lib/api';

// Warm taupe from the reference shot — sits between C.sand and C.bg.
const TAUPE = '#cdb19b';

export function CirclePhoto({ photo, name, size = 104, index = 0 }: {
  photo?: string; name?: string; size?: number; index?: number;
}) {
  const dark = index % 2 === 0;
  const uri = imgUrl(photo);
  return (
    <View style={{
      width: size, height: size, borderRadius: size / 2, overflow: 'hidden',
      backgroundColor: dark ? C.ink : TAUPE, alignItems: 'center', justifyContent: 'center',
    }}>
      {uri ? (
        <Image source={{ uri }} style={{ width: size, height: size }} resizeMode="cover" />
      ) : (
        <Text style={{ color: dark ? '#fff' : C.ink, fontFamily: serif, fontSize: size * 0.36 }}>
          {(name || '?').trim().charAt(0).toUpperCase()}
        </Text>
      )}
    </View>
  );
}

export default function PersonCard({ photo, name, sub, badge, action, actionIcon, actionDisabled, onAction, onPress, index = 0, style }: {
  photo?: string; name: string; sub?: string; badge?: string;
  action?: string; actionIcon?: keyof typeof Ionicons.glyphMap;
  actionDisabled?: boolean; onAction?: () => void;
  onPress?: () => void; index?: number; style?: ViewStyle;
}) {
  const [tip, setTip] = useState(false);
  const tipTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const showTip = () => {
    setTip(true);
    if (tipTimer.current) clearTimeout(tipTimer.current);
    tipTimer.current = setTimeout(() => setTip(false), 1400);
  };
  return (
    <View style={[st.card, style]}>
      <Pressable onPress={onPress} style={st.center}>
        <View style={st.photoWrap}>
          <CirclePhoto photo={photo} name={name} index={index} />
        </View>
        {!!badge && (
          <View style={st.badge}><Text style={st.badgeT}>{badge}</Text></View>
        )}
        <Text style={st.name} numberOfLines={1}>{name}</Text>
        {!!sub && <Text style={st.sub} numberOfLines={1}>{sub}</Text>}
      </Pressable>
      {!!action && (
        <View>
          {tip && (
            <View style={st.tip}><Text style={st.tipT}>{action}</Text></View>
          )}
          <Pressable
            style={[st.act, actionDisabled && st.actOff]}
            disabled={actionDisabled}
            onPress={onAction}
            onLongPress={showTip}
            delayLongPress={350}
            accessibilityLabel={action}
            accessibilityHint={action}>
            <Ionicons
              name={actionIcon ?? 'ellipsis-horizontal'}
              size={17}
              color={actionDisabled ? C.soft : '#fff'} />
          </Pressable>
        </View>
      )}
    </View>
  );
}

const st = StyleSheet.create({
  center: { alignItems: 'center', justifyContent: 'center' },
  card: { alignItems: 'center', marginBottom: 14 },
  photoWrap: { marginTop: 4 },
  badge: {
    backgroundColor: '#1e1b18', borderRadius: 99,
    paddingHorizontal: 9, paddingVertical: 4, marginTop: 9,
  },
  badgeT: { color: '#f5ead9', fontSize: 10.5, fontWeight: '700' },
  name: { fontFamily: serif, fontSize: 15.5, color: C.ink, marginTop: 8 },
  sub: { color: C.soft, fontSize: 11, marginTop: 1 },
  act: {
    marginTop: 7, backgroundColor: C.ink, borderRadius: 99,
    width: 34, height: 34, alignItems: 'center', justifyContent: 'center',
    alignSelf: 'center',
    borderWidth: 1, borderColor: C.ink,
  },
  actOff: { backgroundColor: 'transparent', borderColor: '#cbb8ab' },
  tip: {
    position: 'absolute', bottom: 40, alignSelf: 'center', zIndex: 10,
    backgroundColor: '#1e1b18', borderRadius: 8,
    paddingHorizontal: 9, paddingVertical: 4,
  },
  tipT: { color: '#f5ead9', fontSize: 11, fontWeight: '700' },
});
