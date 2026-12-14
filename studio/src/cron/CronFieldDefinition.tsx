import React from "react";
import { injectable } from "inversify";
import { useTranslation } from "@pimcore/studio-ui-bundle/app";
import { Form, Input } from "@pimcore/studio-ui-bundle/components";
import { DynamicTypeFieldDefinitionDataAbstract } from "@pimcore/studio-ui-bundle/modules/field-definitions";
import { type ElementIcon } from "@pimcore/studio-ui-bundle/modules/widget-manager";

const AdditionalRegexFormItem = (): React.JSX.Element => {
    const { t } = useTranslation();

    return (
      <Form.Item
        label={ t("cron.additional-regex") }
        name="regex"
        tooltip={ t("cron.additional-regex-tooltip") }
      >
        <Input />
      </Form.Item>
    );
};

@injectable()
export class CronFieldDefinition extends DynamicTypeFieldDefinitionDataAbstract {
    id: string = "cron";

    getIcon(): ElementIcon {
        return { type: "name", value: "schedule" };
    }

    getGroup(): string[] {
        return [...super.getGroup(), "text"];
    }

    getSpecificFormFields(): React.JSX.Element {
        return <AdditionalRegexFormItem />;
    }
}
