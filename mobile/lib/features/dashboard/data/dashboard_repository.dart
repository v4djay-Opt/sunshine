import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../domain/campaign_detail.dart';
import '../domain/campaign_summary.dart';
import '../domain/dashboard_filter.dart';
import '../domain/dashboard_summary.dart';

final dashboardRepositoryProvider = Provider<DashboardRepository>((ref) {
  return ApiDashboardRepository(ref.watch(apiClientProvider));
});

abstract interface class DashboardRepository {
  Future<DashboardSummary> fetchSummary(DashboardFilter filter);

  Future<CampaignPage> fetchCampaigns({
    required DashboardFilter filter,
    required int page,
    required int perPage,
    String search,
    String? status,
  });

  Future<CampaignDetail> fetchCampaignDetail(
    int campaignId,
    DashboardFilter filter,
  );
}

class ApiDashboardRepository implements DashboardRepository {
  const ApiDashboardRepository(this._apiClient);

  final ApiClient _apiClient;

  @override
  Future<DashboardSummary> fetchSummary(DashboardFilter filter) async {
    final data = await _apiClient.get(
      '/dashboard/summary',
      queryParameters: filter.toQueryParameters(),
    );
    if (data is! Map) {
      throw const ApiException('The dashboard response was invalid.');
    }
    return DashboardSummary.fromJson(Map<String, dynamic>.from(data));
  }

  @override
  Future<CampaignPage> fetchCampaigns({
    required DashboardFilter filter,
    required int page,
    required int perPage,
    String search = '',
    String? status,
  }) async {
    final parameters = <String, dynamic>{
      ...filter.toQueryParameters(),
      'page': page,
      'per_page': perPage,
      if (search.trim().isNotEmpty) 'search': search.trim(),
    };
    if (status != null) {
      parameters['status'] = status;
    }
    final envelope = await _apiClient.getEnvelope(
      '/campaigns',
      queryParameters: parameters,
    );
    return CampaignPage.fromEnvelope(envelope);
  }

  @override
  Future<CampaignDetail> fetchCampaignDetail(
    int campaignId,
    DashboardFilter filter,
  ) async {
    final data = await _apiClient.get(
      '/campaigns/$campaignId',
      queryParameters: filter.toQueryParameters(),
    );
    if (data is! Map) {
      throw const ApiException('The campaign detail response was invalid.');
    }
    return CampaignDetail.fromJson(Map<String, dynamic>.from(data));
  }
}
