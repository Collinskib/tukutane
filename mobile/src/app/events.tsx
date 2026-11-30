import React, { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../lib/api';
import { Empty, Err, Loading, Screen } from '../components/ui';
import EventCard, { Ev } from '../components/EventCard';
import { C } from '../lib/theme';

export default function Events() {
  const [items, setItems] = useState<Ev[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [err, setErr] = useState('');
  const [page, setPage] = useState(1);

  const load = useCallback(async (p = 1, append = false) => {
    try {
      const d = await api('feed', { page: p, per: 20 });
      setItems((old) => (append ? [...old, ...d.items] : d.items));
      setPage(p);
      setErr('');
    } catch (e: any) {
      setErr(e.message);
    }
    setLoading(false); setRefreshing(false);
  }, []);

  useFocusEffect(useCallback(() => { load(1); }, [load]));

  return (
    <Screen bottom>
      <FlatList
        data={items}
        keyExtractor={(e) => String(e.id)}
        renderItem={({ item }) => <EventCard ev={item} />}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(1); }} tintColor={C.green} />}
        onEndReached={() => items.length >= 20 * page && load(page + 1, true)}
        onEndReachedThreshold={0.4}
        ListHeaderComponent={
          <View>
            <Pressable onPress={() => router.back()}><Text style={s.back}>‹ Back</Text></Pressable>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
              <Text style={s.h}>Events</Text>
              <Pressable style={s.create} onPress={() => router.push('/event/edit')}>
                <Text style={s.createTxt}>＋ Create event</Text>
              </Pressable>
            </View>
            <Text style={s.sub}>Posted events near you</Text>
            <Err msg={err} />
            {loading && <Loading />}
          </View>
        }
        ListEmptyComponent={() => (loading ? null : <Empty msg="No events posted yet — create the first one!" />)}
      />
    </Screen>
  );
}

const s = StyleSheet.create({
  back: { color: C.green, fontWeight: '600', marginBottom: 8 },
  h: { fontSize: 24, fontWeight: '700', color: C.ink },
  create: { backgroundColor: C.green, borderRadius: 99, paddingHorizontal: 14, paddingVertical: 8 },
  createTxt: { color: '#fff', fontWeight: '700', fontSize: 14 },
  sub: { color: C.soft, marginBottom: 12 },
});
