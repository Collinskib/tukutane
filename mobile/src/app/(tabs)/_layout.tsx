import React, { useCallback, useState } from 'react';
import { Text } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Tabs, useFocusEffect } from 'expo-router';
import { api } from '../../lib/api';
import { C } from '../../lib/theme';

export const unstable_settings = { initialRouteName: 'discover' };

function TabIcon({ emoji, focused }: { emoji: string; focused: boolean }) {
  return <Text style={{ fontSize: 22, opacity: focused ? 1 : 0.5 }}>{emoji}</Text>;
}

export default function TabsLayout() {
  const [unread, setUnread] = useState(0);
  const insets = useSafeAreaInsets();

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
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: C.green,
        tabBarInactiveTintColor: C.soft,
        tabBarStyle: {
          backgroundColor: C.cream, borderTopColor: C.line,
          height: 62 + insets.bottom, paddingBottom: 8 + insets.bottom,
        },
        tabBarLabelStyle: { fontSize: 11 },
      }}>
      <Tabs.Screen name="chats" options={{
        title: 'Messages',
        tabBarBadge: unread > 0 ? unread : undefined,
        tabBarIcon: (p) => <TabIcon emoji="💬" focused={p.focused} />,
      }} />
      <Tabs.Screen name="discover" options={{
        title: 'Home',
        tabBarIcon: (p) => <TabIcon emoji="🏠" focused={p.focused} />,
      }} />
      <Tabs.Screen name="plans" options={{
        title: 'My Plan',
        tabBarIcon: (p) => <TabIcon emoji="📅" focused={p.focused} />,
      }} />
      {/* Still routable via /people, just not a tab item. */}
      <Tabs.Screen name="people" options={{ href: null }} />
    </Tabs>
  );
}
