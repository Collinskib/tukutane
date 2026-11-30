import React, { useMemo, useRef, useState } from 'react';
import { Pressable, StyleSheet, Text, View, ViewStyle } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import Svg, { ClipPath, Defs, Image as SvgImage, Path } from 'react-native-svg';
import { C, serif } from '../lib/theme';
import { imgUrl } from '../lib/api';

// Warm taupe from the reference shot — sits between C.sand and C.bg.
const TAUPE = '#cdb19b';
let seq = 0;

// Closed catmull-rom → cubic bezier for a smooth organic blob.
function blobPath(size: number, seed: number) {
  const c = size / 2;
  const n = 16;
  const phase = seed * 1.7;
  const pts: [number, number][] = [];
  for (let i = 0; i < n; i++) {
    const a = (i / n) * Math.PI * 2;
    const rad = size * (0.41 + 0.075 * Math.sin(3.5 * a + phase) + 0.02 * Math.sin(7 * a + phase * 2.3));
    pts.push([c + rad * Math.cos(a), c + rad * Math.sin(a)]);
  }
  let d = `M ${pts[0][0].toFixed(1)} ${pts[0][1].toFixed(1)}`;
  for (let i = 0; i < n; i++) {
    const p0 = pts[(i - 1 + n) % n], p1 = pts[i], p2 = pts[(i + 1) % n], p3 = pts[(i + 2) % n];
    d += ` C ${(p1[0] + (p2[0] - p0[0]) / 6).toFixed(1)} ${(p1[1] + (p2[1] - p0[1]) / 6).toFixed(1)}`
      + ` ${(p2[0] - (p3[0] - p1[0]) / 6).toFixed(1)} ${(p2[1] - (p3[1] - p1[1]) / 6).toFixed(1)}`
      + ` ${p2[0].toFixed(1)} ${p2[1].toFixed(1)}`;
  }
  return d + ' Z';
}

export function BlobPhoto({ photo, name, size = 104, index = 0 }: {
  photo?: string; name?: string; size?: number; index?: number;
}) {
  const id = useMemo(() => `blob${++seq}`, []);
  const d = useMemo(() => blobPath(size, index + 1), [size, index]);
  const dark = index % 2 === 0;
  const uri = imgUrl(photo);
  const rot = (((index * 31) % 13) - 6).toFixed(1);
  return (
    <View style={{ width: size, height: size, transform: [{ rotate: `${rot}deg` }] }}>
      <Svg width={size} height={size}>
        <Defs>
          <ClipPath id={id}><Path d={d} /></ClipPath>
        </Defs>
        <Path d={d} fill={dark ? C.ink : TAUPE} />
        {uri ? (
          <SvgImage
            href={{ uri }} x={0} y={0} width={size} height={size}
            preserveAspectRatio="xMidYMid meet" clipPath={`url(#${id})`}
          />
        ) : null}
      </Svg>
      {!uri && (
        <View style={[StyleSheet.absoluteFill, st.center]}>
          <Text style={{ color: dark ? '#fff' : C.ink, fontFamily: serif, fontSize: size * 0.36 }}>
            {(name || '?').trim().charAt(0).toUpperCase()}
          </Text>
        </View>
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
    <View style={[st.card, index % 2 === 1 && { marginTop: 26 }, style]}>
      <Pressable onPress={onPress} style={st.center}>
        <View style={st.photoWrap}>
          <BlobPhoto photo={photo} name={name} index={index} />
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
