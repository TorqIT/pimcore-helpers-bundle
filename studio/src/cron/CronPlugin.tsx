import { container, type IAbstractPlugin } from "@pimcore/studio-ui-bundle";
import { serviceIds } from "@pimcore/studio-ui-bundle/app";
import { type IconColorGroupsRegistry } from "@pimcore/studio-ui-bundle/components";
import { type DynamicTypeObjectDataRegistry } from "@pimcore/studio-ui-bundle/modules/element";
import { type DynamicTypeFieldDefinitionRegistry } from "@pimcore/studio-ui-bundle/modules/field-definitions";
import { CronFieldDefinition } from "./CronFieldDefinition";
import { CronObjectData } from "./CronObjectData";

const CRON_SERVICE_ID = "PimcoreHelpersBundle/DynamicTypes/ObjectData/Cron";
const CRON_DEFINITION_SERVICE_ID = "PimcoreHelpersBundle/DynamicTypes/FieldDefinition/Cron";

export const CronPlugin: IAbstractPlugin = {
    name: "CronPlugin",

    onInit: ({ container }): void => {
        container.bind(CRON_SERVICE_ID).to(CronObjectData).inSingletonScope();
        container.bind(CRON_DEFINITION_SERVICE_ID).to(CronFieldDefinition).inSingletonScope();
    },

    onStartup: ({ moduleSystem }): void => {
        moduleSystem.registerModule({
            onInit: (): void => {
                const colorGroupRegistry = container.get<IconColorGroupsRegistry>(serviceIds.iconColorGroupsRegistry);
                colorGroupRegistry.addToGroup("fieldDefinition", "schedule", "colorCodingMint2");

                const objectDataRegistry = container.get<DynamicTypeObjectDataRegistry>(
                    serviceIds["DynamicTypes/ObjectDataRegistry"],
                );
                objectDataRegistry.registerDynamicType(container.get(CRON_SERVICE_ID));

                const fieldDefinitionRegistry = container.get<DynamicTypeFieldDefinitionRegistry>(
                    serviceIds["DynamicTypes/FieldDefinitionRegistry"],
                );
                fieldDefinitionRegistry.registerDynamicType(container.get(CRON_DEFINITION_SERVICE_ID));
            },
        });
    },
};
