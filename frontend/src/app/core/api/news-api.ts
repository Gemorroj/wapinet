import { Injectable, inject } from '@angular/core';

import { Api } from '../../api/generated/api';
import { deleteApiAdminNewsDelete, getApiNewsList, getApiNewsShow, patchApiAdminNewsUpdate, postApiAdminNewsCreate } from '../../api/generated/functions';
import { AdminNewsRequest, NewsListResponse, NewsResponse } from '../../api/generated/models';

@Injectable({ providedIn: 'root' })
export class NewsApi {
    private readonly api = inject(Api);

    list(page = 1): Promise<NewsListResponse> {
        return this.api.invoke(getApiNewsList, { page });
    }

    show(id: number): Promise<NewsResponse> {
        return this.api.invoke(getApiNewsShow, { id: String(id) });
    }

    create(body: AdminNewsRequest): Promise<NewsResponse> {
        return this.api.invoke(postApiAdminNewsCreate, { body });
    }

    update(id: number, body: AdminNewsRequest): Promise<NewsResponse> {
        return this.api.invoke(patchApiAdminNewsUpdate, { id: String(id), body });
    }

    async delete(id: number): Promise<void> {
        await this.api.invoke(deleteApiAdminNewsDelete, { id: String(id) });
    }
}
