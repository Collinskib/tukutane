import React, { useCallback, useState } from 'react';
import { Pressable, StyleSheet, View, Text } from 'react-native';
import { Tabs, useFocusEffect } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { api } from '../../lib/api';
import { C } from '../../lib/theme';

export const unstable_settings = { initialRouteName: 'discover' };

const ICONS: Record<string, { off: keyof typeof Ionicons.glyphMap; on: keyof typeof Ionicons.glyphMap; color: string }> = {
  chats: { off: 'chatbubble-ellipses-outline', on: 'chatbubble-ellipses', color: C.green },
  discover: { off: 'home-outline', on: 'home', color: C.accent },
  plans: { off: 'calendar-outline', on: 'calendar', color: '#6b5410' },
};

type PillProps = {
  state: { index: number; routes: { key: string; name: string }[] };
  descriptors: Record<string, { options: Record<string, any> }>;
  emitter: { emit: (e: any) => any };
  navigateToTab: (routeKey: string) => void;
  insets: { bottom: number };
  unread: number;
};

function PillTabBar({ state, descriptors, emitter, navigateToTab, insets, unread }: PillProps) {
  return (
    <View style={[tb.wrap, { bottom: 16 + insets.bottom }]} pointerEvents="box-none">
      <View style={tb.pill}>
        {state.routes.map((route, i) => {
          const opts = descriptors[route.key].options;
          if (opts.href === null) return null;
          const focused = state.index === i;
          const ic = ICONS[route.name] ?? { off: 'ellipse-outline' as const, on: 'ellipse' as const, color: C.ink };
          return (
            <Pressable
              key={route.key}
              accessibilityRole="button"
              accessibilityLabel={String(opts.title ?? route.name)}
              onPress={() => {
                const e = emitter.emit({ type: 'tabPress', target: route.key, canPreventDefault: true });
                if (!e?.defaultPrevented) navigateToTab(route.key);
              }}
              style={[tb.item, focused && tb.itemOn]}>
              <Ionicons name={focused ? ic.on : ic.off} size={22} color={focused ? C.sand : ic.color} />
              <Text style={[tb.label, { color: focused ? C.sand : ic.color }]}>
                {String(opts.title ?? route.name)}
              </Text>
              {route.name === 'chats' && unread > 0 && (
                <View style={tb.badge}><Text style={tb.badgeT}>{unread > 99 ? '99+' : unread}</Text></View>
              )}
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

export default function TabsLayout() {
  const [unread, setUnread] = useState(0);

  const poll = useCallback(async () => {
    try {
      const d = await api('notifications', { count: 1 });
      setUnread((d.unreadMsg ?? 0) + (d.unread ?? 0));
    } catch { /* offline */ }
  }, []);

  useFocusEffect(useCallback(() => {
    poll();
    const t = setInterval(poll, 30000);
    return () => clearInterval(t);
  }, [poll]));

  return (
    <Tabs
      tabBar={(props) => <PillTabBar {...props} unread={unread} />}
      screenOptions={{ headerShown: false }}>
      <Tabs.Screen name="chats" options={{ title: 'Messages' }} />
      <Tabs.Screen name="discover" options={{ title: 'Home' }} />
      <Tabs.Screen name="plans" options={{ title: 'My Plan' }} />
      {/* Still routable via /people, just not a tab item. */}
      <Tabs.Screen name="people" options={{ href: null }} />
    </Tabs>
  );
}

const tb = StyleSheet.create({
  wrap: {
    position: 'absolute', left: 0, right: 0,
    alignItems: 'center',
  },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-evenly',
    backgroundColor: '#ffffff',
    borderRadius: 44,
    paddingVertical: 10,
    paddingHorizontal: 14,
    minWidth: '62%',
    shadowColor: '#3d2b23',
    shadowOpacity: 0.18,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 6 },
    elevation: 10,
  },
  item: {
    width: 64,
    height: 58,
    borderRadius: 24,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 2,
  },
  label: { fontSize: 10, fontWeight: '600' },
  itemOn: {
    backgroundColor: C.ink,
  },
  badge: {
    position: 'absolute', top: 4, right: 4,
    minWidth: 18, height: 18, borderRadius: 9,
    backgroundColor: C.accent,
    alignItems: 'center', justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badgeT: { color: '#fff', fontSize: 10, fontWeight: '700' },
});
