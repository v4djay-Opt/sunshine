import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../data/dashboard_repository.dart';
import '../domain/campaign_detail.dart';
import '../domain/campaign_summary.dart';
import '../domain/dashboard_filter.dart';
import '../domain/dashboard_summary.dart';

final dashboardFilterProvider =
    StateNotifierProvider<DashboardFilterController, DashboardFilter>((ref) {
      return DashboardFilterController();
    });

final dashboardSummaryProvider = FutureProvider.autoDispose<DashboardSummary>((
  ref,
) {
  final filter = ref.watch(dashboardFilterProvider);
  return ref.watch(dashboardRepositoryProvider).fetchSummary(filter);
});

final campaignDetailProvider = FutureProvider.autoDispose
    .family<CampaignDetail, int>((ref, campaignId) {
      final filter = ref.watch(dashboardFilterProvider);
      return ref
          .watch(dashboardRepositoryProvider)
          .fetchCampaignDetail(campaignId, filter);
    });

final campaignsControllerProvider =
    StateNotifierProvider.autoDispose<CampaignsController, CampaignsState>((
      ref,
    ) {
      final controller = CampaignsController(
        ref.watch(dashboardRepositoryProvider),
        ref.read(dashboardFilterProvider),
      );
      ref.listen<DashboardFilter>(dashboardFilterProvider, (previous, next) {
        unawaited(controller.updateFilter(next));
      });
      unawaited(controller.load());
      return controller;
    });

class DashboardFilterController extends StateNotifier<DashboardFilter> {
  DashboardFilterController() : super(const DashboardFilter());

  void selectPreset(DashboardDatePreset preset) {
    if (preset == DashboardDatePreset.custom) {
      return;
    }
    state = DashboardFilter(preset: preset);
  }

  void selectCustomRange(DashboardDateRange range) {
    state = DashboardFilter(
      preset: DashboardDatePreset.custom,
      customRange: range,
    );
  }
}

class CampaignsState {
  const CampaignsState({
    this.campaigns = const [],
    this.pagination = const CampaignPagination.empty(),
    this.search = '',
    this.status,
    this.isLoading = false,
    this.isRefreshing = false,
    this.isLoadingMore = false,
    this.errorMessage,
  });

  final List<CampaignSummary> campaigns;
  final CampaignPagination pagination;
  final String search;
  final String? status;
  final bool isLoading;
  final bool isRefreshing;
  final bool isLoadingMore;
  final String? errorMessage;

  bool get hasMore => pagination.hasMore;

  CampaignsState copyWith({
    List<CampaignSummary>? campaigns,
    CampaignPagination? pagination,
    String? search,
    Object? status = _unset,
    bool? isLoading,
    bool? isRefreshing,
    bool? isLoadingMore,
    Object? errorMessage = _unset,
  }) {
    return CampaignsState(
      campaigns: campaigns ?? this.campaigns,
      pagination: pagination ?? this.pagination,
      search: search ?? this.search,
      status: status == _unset ? this.status : status as String?,
      isLoading: isLoading ?? this.isLoading,
      isRefreshing: isRefreshing ?? this.isRefreshing,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      errorMessage: errorMessage == _unset
          ? this.errorMessage
          : errorMessage as String?,
    );
  }
}

const _unset = Object();

class CampaignsController extends StateNotifier<CampaignsState> {
  CampaignsController(this._repository, this._filter)
    : super(const CampaignsState());

  static const _perPage = 20;

  final DashboardRepository _repository;
  DashboardFilter _filter;
  int _requestSerial = 0;

  Future<void> load({bool refresh = false}) async {
    final request = ++_requestSerial;
    state = state.copyWith(
      campaigns: refresh ? state.campaigns : const [],
      pagination: refresh ? state.pagination : const CampaignPagination.empty(),
      isLoading: !refresh,
      isRefreshing: refresh,
      isLoadingMore: false,
      errorMessage: null,
    );

    try {
      final page = await _repository.fetchCampaigns(
        filter: _filter,
        page: 1,
        perPage: _perPage,
        search: state.search,
        status: state.status,
      );
      if (request != _requestSerial) {
        return;
      }
      state = state.copyWith(
        campaigns: page.campaigns,
        pagination: page.pagination,
        isLoading: false,
        isRefreshing: false,
        errorMessage: null,
      );
    } catch (error) {
      if (request != _requestSerial) {
        return;
      }
      state = state.copyWith(
        isLoading: false,
        isRefreshing: false,
        errorMessage: _message(error),
      );
    }
  }

  Future<void> loadMore() async {
    if (!state.hasMore || state.isLoadingMore || state.isLoading) {
      return;
    }

    final request = ++_requestSerial;
    state = state.copyWith(isLoadingMore: true, errorMessage: null);
    try {
      final page = await _repository.fetchCampaigns(
        filter: _filter,
        page: state.pagination.currentPage + 1,
        perPage: _perPage,
        search: state.search,
        status: state.status,
      );
      if (request != _requestSerial) {
        return;
      }
      state = state.copyWith(
        campaigns: [...state.campaigns, ...page.campaigns],
        pagination: page.pagination,
        isLoadingMore: false,
        errorMessage: null,
      );
    } catch (error) {
      if (request != _requestSerial) {
        return;
      }
      state = state.copyWith(
        isLoadingMore: false,
        errorMessage: _message(error),
      );
    }
  }

  Future<void> setSearch(String search) async {
    final normalized = search.trim();
    if (normalized == state.search) {
      return;
    }
    state = state.copyWith(search: normalized);
    await load();
  }

  Future<void> setStatus(String? status) async {
    if (status == state.status) {
      return;
    }
    state = state.copyWith(status: status);
    await load();
  }

  Future<void> updateFilter(DashboardFilter filter) async {
    _filter = filter;
    await load();
  }

  String _message(Object error) {
    if (error is ApiException) {
      return error.message;
    }
    return 'Campaigns could not be loaded.';
  }
}
