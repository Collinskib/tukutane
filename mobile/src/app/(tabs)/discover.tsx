import React, { useCallback, useRef, useState } from 'react';
import { FlatList, ImageBackground, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/store';
import { Chip, Empty, Err, Input, Loading, Screen, Select } from '../../components/ui';
import EventCard, { Ev } from '../../components/EventCard';
import TopBar from '../../components/TopBar';
import { C, serifBlack } from '../../lib/theme';

const WHEN = [['', 'Any time'], ['today', 'Today'], ['tomorrow', 'Tomorrow'], ['weekend', 'This weekend']];
const COST = [['', 'Any cost'], ['free', 'Free'], ['paid', 'Paid']];
const SORT = [['soon', 'Soonest'], ['popular', 'Popular'], ['featured', 'Featured']];

export default function Discover() {
  const { meta } = useAuth();
  const [items, setItems] = useState<Ev[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [err, setErr] = useState('');
  const [page, setPage] = useState(1);
  const [showFilters, setShowFilters] = useState(false);
  const [f, setF] = useState({ county: '', area: '', interest: '', when: '', cost: '', sort: 'soon', q: '' });
  const deb = useRef<ReturnType<typeof setTimeout> | null>(null);

  const load = useCallback(async (p = 1, append = false, ff = f) => {
    try {
      const d = await api('feed', { ...ff, page: p, per: 20 });
      setItems((old) => (append ? [...old, ...d.items] : d.items));
      setPage(p);
      setErr('');
    } catch (e: any) {
      setErr(e.message);
    }
    setLoading(false); setRefreshing(false);
  }, [f]);

  useFocusEffect(useCallback(() => { load(1); }, [load]));

  const applyF = (patch: Partial<typeof f>) => { setLoading(true); setF((p) => ({ ...p, ...patch })); };

  const onSearch = (q: string) => {
    setF((p) => ({ ...p, q }));
    if (deb.current) clearTimeout(deb.current);
    deb.current = setTimeout(() => { setLoading(true); load(1, false, { ...f, q }); }, 350);
  };

  const subs = f.county ? Object.keys(meta?.areas?.[f.county] ?? {}) : [];
  const activeFilterCount = [f.county, f.area, f.interest, f.when, f.cost].filter(Boolean).length + (f.sort !== 'soon' ? 1 : 0);

  return (
    <Screen>
      <TopBar />
      <FlatList
        data={items}
        keyExtractor={(e) => String(e.id)}
        contentContainerStyle={{ paddingBottom: 120 }}
        renderItem={({ item }) => <EventCard ev={item} />}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(1); }} tintColor={C.green} />}
        onEndReached={() => items.length >= 20 * page && load(page + 1, true)}
        onEndReachedThreshold={0.4}
        ListHeaderComponent={
          <View>
            <View style={s.hubRow}>
              <Pressable style={s.hubBtn} onPress={() => router.push('/friends')}>
                <Text style={s.hubEmoji}>🧑‍🤝‍🧑</Text>
                <Text style={s.hubTxt}>People</Text>
              </Pressable>
              <Pressable style={s.hubBtn} onPress={() => router.push('/events')}>
                <Text style={s.hubEmoji}>📅</Text>
                <Text style={s.hubTxt}>Events</Text>
              </Pressable>
              <Pressable style={s.hubBtn} onPress={() => router.push('/venues')}>
                <Text style={s.hubEmoji}>🏪</Text>
                <Text style={s.hubTxt}>Business</Text>
              </Pressable>
            </View>

            {/* hero */}
            <ImageBackground
              source={require('../../../assets/hero.webp')}
              style={s.hero} imageStyle={{ borderRadius: 22 }}>
              <View style={s.heroShade}>
                <View style={s.heroChip}>
                  <Text style={s.heroTitle}>Find your people.</Text>
                </View>
              </View>
            </ImageBackground>

            <View style={{ flexDirection: 'row', gap: 8, marginBottom: 10 }}>
              <View style={{ flex: 1 }}>
                <Input placeholder="Search events, places…" value={f.q} onChangeText={onSearch} />
              </View>
              <Pressable
                style={[s.filterBtn, showFilters && s.filterBtnOn]}
                onPress={() => setShowFilters((v) => !v)}>
                <Ionicons name="options-outline" size={17} color={showFilters ? '#fff' : C.green} />
                <Text style={[s.filterBtnT, showFilters && { color: '#fff' }]}>
                  {showFilters ? 'Hide' : 'Filters'}
                </Text>
                {!showFilters && activeFilterCount > 0 && (
                  <View style={s.filterDot}><Text style={s.filterDotT}>{activeFilterCount}</Text></View>
                )}
              </Pressable>
            </View>

            {showFilters && (
              <View style={s.filters}>
                <Select label="County" value={f.county}
                  options={[{ value: '', label: 'All counties' }, ...(meta?.counties ?? []).map((c) => ({ value: c, label: c }))]}
                  onChange={(v) => applyF({ county: v, area: '' })} />
                <Select label="Area" value={f.area}
                  options={[{ value: '', label: 'Any area' }, ...subs.map((a) => ({ value: a, label: a }))]}
                  onChange={(v) => applyF({ area: v })} />
                <Select label="Sort" value={f.sort}
                  options={SORT.map(([v, l]) => ({ value: v, label: l }))}
                  onChange={(v) => applyF({ sort: v })} />
                <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 2 }}>
                  {['All interests', ...(meta?.categories ?? [])].map((c) => (
                    <Chip key={c} label={c} active={(f.interest || 'All interests') === c}
                      onPress={() => applyF({ interest: c === 'All interests' ? '' : c })} />
                  ))}
                </ScrollView>
                <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                  {WHEN.map(([v, l]) => (
                    <Chip key={v} label={l} active={f.when === v} onPress={() => applyF({ when: v })} />
                  ))}
                  {COST.map(([v, l]) => (
                    <Chip key={v} label={l} active={f.cost === v} onPress={() => applyF({ cost: v })} />
                  ))}
                </ScrollView>
              </View>
            )}

            <Text style={s.h2}>Events nearby</Text>
            <Err msg={err} />
            {loading && <Loading />}
          </View>
        }
        ListEmptyComponent={() => (loading ? null : <Empty msg="Nothing matches — try widening your filters." />)}
      />
    </Screen>
  );
}

const s = StyleSheet.create({
  hubRow: { flexDirection: 'row', gap: 8, marginBottom: 10 },
  hubBtn: {
    flex: 1, alignItems: 'center', justifyContent: 'center', gap: 2,
    backgroundColor: C.card, borderWidth: 1, borderColor: '#e4e6db',
    borderRadius: 14, paddingVertical: 10,
  },
  hubEmoji: { fontSize: 20 },
  hubTxt: { color: C.deep, fontWeight: '700', fontSize: 13 },
  hero: { height: 156, marginBottom: 14 },
  heroShade: {
    flex: 1, borderRadius: 22, backgroundColor: 'rgba(22,62,49,0.22)',
    padding: 12, justifyContent: 'flex-end',
  },
  heroChip: {
    alignSelf: 'flex-start', borderRadius: 14,
    backgroundColor: 'rgba(22,62,49,0.55)',
    paddingHorizontal: 14, paddingVertical: 8,
  },
  heroTitle: { fontFamily: serifBlack, fontSize: 22, color: '#fff8e3' },
  filterBtn: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: C.card, borderWidth: 1, borderColor: '#d8ddd3',
    borderRadius: 99, paddingHorizontal: 14,
  },
  filterBtnOn: { backgroundColor: C.green, borderColor: C.green },
  filterBtnT: { color: C.green, fontWeight: '700', fontSize: 13 },
  filterDot: {
    minWidth: 18, height: 18, borderRadius: 9,
    backgroundColor: C.accent, alignItems: 'center', justifyContent: 'center',
    paddingHorizontal: 4,
  },
  filterDotT: { color: '#fff', fontSize: 10, fontWeight: '800' },
  filters: { marginBottom: 12 },
  h2: { fontFamily: serifBlack, fontSize: 22, color: C.ink, marginBottom: 10 },
});
